<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    private const NEXT_STATUS = [
        'pending' => 'confirmed',
        'confirmed' => 'shipping',
        'shipping' => 'completed',
    ];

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
        $keyword = $request->string('q')->trim()->value();
        $orderCode = ltrim($keyword, '#');

        $query = DB::table('orders')
            ->addSelect(['transfer_reservation_id' => $this->transferReservationId()])
            ->orderByDesc('id');

        if ($keyword !== '') {
            if (ctype_digit($orderCode)) {
                $query->where('id', $orderCode);
            } else {
                $query->where('recipient_name', 'like', '%' . $keyword . '%');
            }
        }

        return view('admin.orders.index', [
            'orders' => $query->paginate(12)->withQueryString(),
            'keyword' => $keyword,
            'statusLabels' => self::STATUS_LABELS,
            'actionLabels' => self::ACTION_LABELS,
        ]);
    }

    public function show(int $order)
    {
        $orderData = DB::table('orders')
            ->addSelect(['transfer_reservation_id' => $this->transferReservationId()])
            ->where('id', $order)
            ->first();

        abort_if($orderData === null, 404);

        $items = DB::table('order_items')
            ->where('order_id', $orderData->id)
            ->orderBy('id')
            ->get();

        return view('admin.orders.show', [
            'order' => $orderData,
            'items' => $items,
            'statusLabels' => self::STATUS_LABELS,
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

        return redirect()->route('admin.orders.index')->with('notice', $message);
    }
    public function verifyTransfer(int $order)
    {
        $updated = DB::table('orders')
            ->where('id', $order)
            ->where('payment_method', 'bank_transfer')
            ->where('status', 'pending')
            ->whereNotNull('transfer_reported_at')
            ->whereNull('transfer_verified_at')
            ->update([
                'transfer_verified_at' => now(),
                'updated_at' => now(),
            ]);

        return redirect()->route('admin.orders.index')->with(
            'notice',
            $updated
                ? 'Đã ghi nhận cửa hàng nhận đủ tiền.'
                : 'Đơn đã thay đổi hoặc hiện không đủ điều kiện đối soát.'
        );
    }
}
