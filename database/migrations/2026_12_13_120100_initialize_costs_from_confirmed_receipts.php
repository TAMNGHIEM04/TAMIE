<?php

use App\Support\InventoryCost;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $starts = DB::table('stock_receipt_items')
                ->where('stock_before', 0)
                ->selectRaw('product_variant_id, MAX(id) AS start_id')
                ->groupBy('product_variant_id')
                ->orderBy('product_variant_id')
                ->get();

            foreach ($starts as $start) {
                $variant = DB::table('product_variants')->where('id', $start->product_variant_id)
                    ->lockForUpdate()->first();
                if ($variant->stock === 0 || $variant->average_unit_cost !== null) {
                    continue;
                }

                $receipts = DB::table('stock_receipt_items as items')
                    ->join('stock_receipts as receipts', 'receipts.id', '=', 'items.stock_receipt_id')
                    ->where('items.product_variant_id', $variant->id)
                    ->where('items.id', '>=', $start->start_id)
                    ->orderBy('items.id')
                    ->get(['items.stock_before', 'items.quantity', 'items.unit_price', 'receipts.received_at']);

                // Earlier cancellations returned stock without a recorded unit cost.
                $hasUnvaluedReturn = DB::table('order_items')
                    ->join('orders', 'orders.id', '=', 'order_items.order_id')
                    ->where('order_items.product_variant_id', $variant->id)
                    ->where('orders.status', 'cancelled')
                    ->where('orders.updated_at', '>=', $receipts->first()->received_at)
                    ->exists();
                if ($hasUnvaluedReturn) {
                    continue;
                }

                $average = null;
                $stockAfterReceipt = 0;
                foreach ($receipts as $receipt) {
                    if ($receipt->stock_before > $stockAfterReceipt) {
                        continue 2;
                    }
                    $average = InventoryCost::afterAddition(
                        $receipt->stock_before, $average, $receipt->quantity, (string) $receipt->unit_price
                    );
                    $stockAfterReceipt = $receipt->stock_before + $receipt->quantity;
                }

                if ($variant->stock <= $stockAfterReceipt) {
                    DB::table('product_variants')->where('id', $variant->id)->update(['average_unit_cost' => $average]);
                }
            }
        }, 3);
    }

    public function down(): void
    {
        // Rolling back the schema removes the cost column. Keep any costs recorded since deployment.
    }
};
