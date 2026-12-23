<?php

namespace App\Http\Controllers;

use App\Models\Review;
use App\Queries\OrderItems;
use App\Support\InventoryLots;
use App\Support\OrderTransfer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    private const STATUS_LABELS = [
        'pending' => 'Chờ xác nhận',
        'confirmed' => 'Đã xác nhận',
        'shipping' => 'Đang giao',
        'completed' => 'Hoàn thành',
        'cancelled' => 'Đã hủy',
    ];

    public function index(Request $request)
    {
        $tabs = ['all' => 'Tất cả'] + self::STATUS_LABELS
            + ['pending_refund' => OrderTransfer::REFUND_STATUS_LABELS['pending_refund']];
        $status = $request->query('status');
        $status = is_string($status) && isset($tabs[$status]) ? $status : 'all';

        $query = DB::table('orders')->where('user_id', $request->user()->id);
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

        $orders = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(10)
            ->appends($status === 'all' ? [] : ['status' => $status]);

        return view('orders.index', [
            'orders' => $orders,
            'orderPreviews' => OrderItems::previewsForOrders($orders->getCollection()->pluck('id'), limit: 1),
            'tabs' => $tabs,
            'counts' => $counts,
            'status' => $status,
            'statusLabels' => self::STATUS_LABELS,
        ]);
    }

    public function show(Request $request, int $order)
    {
        $orderData = DB::table('orders')
            ->where('id', $order)
            ->where('user_id', $request->user()->id)
            ->first();

        abort_if($orderData === null, 404);

        return view('orders.show', [
            'order' => $orderData,
            'statusLabels' => self::STATUS_LABELS,
            'items' => OrderItems::forOrder($orderData->id),
            'transferStatus' => OrderTransfer::cancelledStatus($orderData),
            'hasReviewableProducts' => $orderData->status === 'completed'
                && Review::reviewableProductsForOrder($orderData->id)->exists(),
        ]);
    }
    public function cancel(Request $request, int $order)
    {
        $userId = $request->user()->id;

        DB::transaction(function () use ($order, $userId) {
            $orderData = DB::table('orders')
                ->where('id', $order)
                ->where('user_id', $userId)
                ->lockForUpdate()
                ->first();

            abort_if($orderData === null, 404);

            if (! in_array($orderData->status, ['pending', 'confirmed'], true)) {
                throw ValidationException::withMessages([
                    'cancel' => 'Đơn hàng này không còn đủ điều kiện để hủy.',
                ]);
            }

            $items = DB::table('order_items')
                ->where('order_id', $orderData->id)
                ->orderBy('product_variant_id')
                ->get();

            foreach ($items as $item) {
                $variant = DB::table('product_variants')->where('id', $item->product_variant_id);
                $stock = $variant->lockForUpdate()->first();
                $referenceCost = DB::table('products')->where('id', $stock->product_id)->value('purchase_price');
                InventoryLots::accountForExistingStock($stock->id, $stock->stock, $referenceCost);
                InventoryLots::restore($item);
                $variant->increment('stock', $item->quantity, ['updated_at' => now()]);
            }

            DB::table('orders')
                ->where('id', $orderData->id)
                ->update([
                    'status' => 'cancelled',
                    'updated_at' => now(),
                ]);
        }, 3);

        return redirect()
            ->route('orders.show', ['order' => $order])
            ->with('success', 'Đã hủy đơn hàng.');
    }
}
