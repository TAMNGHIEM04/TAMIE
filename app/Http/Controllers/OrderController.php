<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderController extends Controller
{
    public function index(Request $request)
    {
        $orders = DB::table('orders')
            ->where('user_id', $request->user()->id)
            ->orderByDesc('id')
            ->get();

        return view('orders.index', ['orders' => $orders]);
    }

    public function show(Request $request, int $order)
    {
        $orderData = DB::table('orders')
            ->where('id', $order)
            ->where('user_id', $request->user()->id)
            ->first();

        abort_if($orderData === null, 404);

        $items = DB::table('order_items')
            ->where('order_id', $orderData->id)
            ->orderBy('id')
            ->get();

        return view('orders.show', [
            'order' => $orderData,
            'items' => $items,
            'alreadyReviewed' => \App\Models\Review::alreadySubmittedForOrder($orderData->id),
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
                DB::table('product_variants')
                    ->where('id', $item->product_variant_id)
                    ->increment('stock', $item->quantity, ['updated_at' => now()]);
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