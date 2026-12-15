<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Queries\OrderItems;
use App\Support\OrderTransfer;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class OrderController extends Controller
{
    private const NEXT_STATUS = [
        'pending' => 'confirmed',
        'confirmed' => 'shipping',
        'shipping' => 'completed',
    ];

    private const ORDER_TIMEZONE = 'Asia/Ho_Chi_Minh';

    private const STATUS_LABELS = [
        'pending' => 'Chờ xác nhận',
        'confirmed' => 'Đã xác nhận',
        'shipping' => 'Đang giao',
        'completed' => 'Hoàn thành',
        'cancelled' => 'Đã hủy',
    ];

    private const ACTION_LABELS = [
        'pending' => 'Xác nhận đơn',
        'confirmed' => 'Bàn giao vận chuyển',
        'shipping' => 'Hoàn thành đơn',
    ];

    public function index(Request $request)
    {
        $tabs = ['all' => 'Tất cả'] + self::STATUS_LABELS
            + ['pending_refund' => OrderTransfer::REFUND_STATUS_LABELS['pending_refund']];
        $status = $request->query('status');
        $status = is_string($status) && isset($tabs[$status]) ? $status : 'all';

        $filters = array_filter(
            $request->only('q', 'payment', 'from', 'to'),
            fn ($value) => $value !== null && $value !== ''
        );
        $validator = Validator::make($filters, [
            'q' => ['string', 'max:255'],
            'payment' => [Rule::in(['cod', 'bank_transfer'])],
            'from' => ['date_format:Y-m-d'],
            'to' => ['date_format:Y-m-d'],
        ], [
            'q.string' => 'Từ khóa tìm kiếm không hợp lệ.',
            'q.max' => 'Từ khóa tìm kiếm tối đa 255 ký tự.',
            'payment.in' => 'Phương thức thanh toán không hợp lệ.',
            'from.date_format' => 'Ngày bắt đầu không hợp lệ.',
            'to.date_format' => 'Ngày kết thúc không hợp lệ.',
        ]);
        $validator->after(function ($validator) use ($filters) {
            if (isset($filters['from'], $filters['to']) && ! $validator->errors()->hasAny(['from', 'to'])
                && $filters['to'] < $filters['from']) {
                $validator->errors()->add('to', 'Ngày kết thúc phải bằng hoặc sau ngày bắt đầu.');
            }
        });

        $query = DB::table('orders');
        if ($validator->fails()) {
            $query->whereRaw('1 = 0');
        } else {
            $this->applyListFilters($query, $validator->validated());
        }

        $statusCounts = (clone $query)->selectRaw('status, COUNT(*) AS total')
            ->groupBy('status')->pluck('total', 'status');
        $counts = ['all' => $statusCounts->sum()] + $statusCounts->all();
        $counts['pending_refund'] = OrderTransfer::pendingRefunds(clone $query)->count();
        $counts['cancelled'] = ($counts['cancelled'] ?? 0) - $counts['pending_refund'];

        if ($status === 'pending_refund') {
            OrderTransfer::pendingRefunds($query);
        } elseif ($status === 'cancelled') {
            OrderTransfer::cancelledOutsideRefundQueue($query);
        } elseif ($status !== 'all') {
            $query->where('status', $status);
        }

        $filters = array_filter($filters, 'is_string');
        $statusQuery = $status === 'all' ? [] : ['status' => $status];
        $direction = $status === 'pending' ? 'asc' : 'desc';
        $orders = $query->orderBy('created_at', $direction)->orderBy('id', $direction)
            ->paginate(10, [
                'id', 'recipient_name', 'recipient_phone', 'created_at', 'total_amount', 'status',
                'payment_method', 'transfer_reported_at', 'transfer_checked_at', 'transfer_verified_at', 'refunded_at',
            ])
            ->appends($statusQuery + $filters);

        foreach ($orders as $order) {
            $order->placedAt = $order->created_at === null ? null
                : CarbonImmutable::parse($order->created_at, config('app.timezone'))->setTimezone(self::ORDER_TIMEZONE);
            $transferLabel = $order->payment_method === 'bank_transfer'
                ? OrderTransfer::cancelledStatus($order) ?? match (true) {
                    $order->transfer_verified_at !== null => 'Đã đối soát',
                    $order->transfer_reported_at !== null => 'Cần đối soát',
                    default => 'Chưa báo chuyển khoản',
                }
                : null;
            $order->transferLabel = in_array($transferLabel, OrderTransfer::REFUND_STATUS_LABELS, true) ? null : $transferLabel;
        }

        return view('admin.orders.index', [
            'orders' => $orders,
            'orderPreviews' => OrderItems::previewsForOrders($orders->getCollection()->pluck('id'), limit: 1),
            'tabs' => $tabs,
            'counts' => $counts,
            'status' => $status,
            'statusQuery' => $statusQuery,
            'filters' => $filters,
            'filterErrors' => $validator->errors(),
            'statusLabels' => self::STATUS_LABELS,
        ]);
    }

    private function applyListFilters(Builder $query, array $filters): void
    {
        if (isset($filters['q'])) {
            $keyword = $filters['q'];
            $orderCode = ltrim($keyword, '#');
            $pattern = '%' . strtr($keyword, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';

            if (str_starts_with($keyword, '#') && ctype_digit($orderCode)) {
                $query->where('id', $orderCode);
            } else {
                $query->where(function (Builder $matches) use ($pattern, $orderCode) {
                    $matches->whereRaw("recipient_name LIKE ? ESCAPE '!'", [$pattern])
                        ->orWhereRaw("recipient_phone LIKE ? ESCAPE '!'", [$pattern]);

                    if (ctype_digit($orderCode)) {
                        $matches->orWhere('id', $orderCode);
                    }
                });
            }
        }

        if (isset($filters['payment'])) {
            $query->where('payment_method', $filters['payment']);
        }

        if (isset($filters['from'])) {
            $start = CarbonImmutable::parse($filters['from'], self::ORDER_TIMEZONE);
            $query->where('created_at', '>=', $start->setTimezone(config('app.timezone')));
        }

        if (isset($filters['to'])) {
            $end = CarbonImmutable::parse($filters['to'], self::ORDER_TIMEZONE)->addDay();
            $query->where('created_at', '<', $end->setTimezone(config('app.timezone')));
        }
    }

    public function show(int $order)
    {
        $orderData = DB::table('orders')
            ->addSelect(['transfer_reservation_id' => $this->transferReservationId()])
            ->where('id', $order)
            ->first();

        abort_if($orderData === null, 404);

        return view('admin.orders.show', [
            'order' => $orderData,
            'items' => OrderItems::forOrder($orderData->id, includeCost: true),
            'transferStatus' => OrderTransfer::cancelledStatus($orderData),
            'transferReceivedAmount' => OrderTransfer::receivedAmount($orderData),
            'statusLabels' => self::STATUS_LABELS,
            'actionLabel' => self::ACTION_LABELS[$orderData->status] ?? null,
        ]);
    }

    private function transferReservationId(): Builder
    {
        return DB::table('checkout_reservations')->select('id')->whereColumn('order_id', 'orders.id');
    }

    public function advance(int $order, string $expectedStatus)
    {
        $message = DB::transaction(function () use ($order, $expectedStatus) {
            $current = DB::table('orders')
                ->where('id', $order)
                ->lockForUpdate()
                ->first();

            abort_if($current === null, 404);

            $next = self::NEXT_STATUS[$current->status] ?? null;

            if ($next === null) {
                return 'Đơn hàng hiện không có bước xử lý tiếp theo.';
            }

            if ($current->payment_method === 'bank_transfer'
                && $current->transfer_verified_at === null) {
                return 'Hãy đối soát và xác nhận đã nhận đủ tiền trước.';
            }

            if ($current->status !== $expectedStatus) {
                return 'Trạng thái đơn đã thay đổi. Hãy kiểm tra lại trước khi tiếp tục.';
            }

            $changes = [
                'status' => $next,
                'updated_at' => now(),
            ];

            if ($next === 'completed') {
                $changes['completed_at'] = now();
            }

            DB::table('orders')->where('id', $order)->update($changes);

            return 'Đã cập nhật đơn #' . $order . ' thành ' . self::STATUS_LABELS[$next] . '.';
        }, 3);

        return redirect()->route('admin.orders.show', $order)->with('notice', $message);
    }

    public function verifyTransfer(int $order)
    {
        $now = now();
        $updated = DB::table('orders')
            ->where('id', $order)
            ->where('payment_method', 'bank_transfer')
            ->where('status', 'pending')
            ->whereNotNull('transfer_reported_at')
            ->whereNull('transfer_verified_at')
            ->update([
                'transfer_verified_at' => $now,
                'transfer_received_amount' => DB::raw('total_amount'),
                'status' => 'confirmed',
                'updated_at' => $now,
            ]);

        return redirect()->route('admin.orders.show', $order)->with(
            'notice',
            $updated
                ? 'Đã ghi nhận cửa hàng nhận đủ tiền và chuyển đơn sang Đã xác nhận.'
                : 'Đơn đã thay đổi hoặc hiện không đủ điều kiện đối soát.'
        );
    }

    public function reconcileCancelledTransfer(Request $request, int $order)
    {
        $data = $request->validate([
            'received_amount' => ['required', 'integer', 'min:0', 'max:999999999999999'],
        ], [
            'received_amount.required' => 'Hãy nhập số tiền thực nhận.',
            'received_amount.integer' => 'Số tiền phải là số nguyên VND.',
            'received_amount.min' => 'Số tiền không thể âm.',
            'received_amount.max' => 'Số tiền vượt giới hạn ghi nhận.',
        ]);

        $amount = (int) $data['received_amount'];
        $now = now();
        $changes = ['transfer_checked_at' => $now, 'updated_at' => $now];
        if ($amount > 0) {
            $changes['transfer_verified_at'] = $now;
            $changes['transfer_received_amount'] = $amount;
        }

        $updated = DB::table('orders')->where('id', $order)
            ->where('payment_method', 'bank_transfer')
            ->where('status', 'cancelled')
            ->whereNotNull('transfer_reported_at')
            ->whereNull('transfer_verified_at')
            ->update($changes);

        $notice = $amount > 0
            ? 'Đã ghi nhận số tiền thực nhận. Đơn đang chờ hoàn tiền.'
            : 'Đã ghi nhận kết quả đối soát: chưa nhận được tiền.';

        return redirect()->route('admin.orders.show', $order)->with(
            'notice', $updated ? $notice : 'Đơn đã thay đổi hoặc hiện không đủ điều kiện đối soát.'
        );
    }

    public function confirmRefund(int $order)
    {
        $now = now();
        $updated = DB::table('orders')->where('id', $order)
            ->where('payment_method', 'bank_transfer')
            ->where('status', 'cancelled')
            ->whereNotNull('transfer_verified_at')
            ->whereNull('refunded_at')
            ->update(['refunded_at' => $now, 'updated_at' => $now]);

        return redirect()->route('admin.orders.show', $order)->with(
            'notice', $updated ? 'Đã ghi nhận khoản hoàn tiền.' : 'Đơn đã thay đổi hoặc hiện không đủ điều kiện hoàn tiền.'
        );
    }
}
