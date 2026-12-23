<?php

namespace App\Support;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

// Call these operations inside the stock transaction, after locking the variant row.
final class InventoryLots
{
    public static function accountForExistingStock(int $variantId, int $stock, int|string|null $referenceCost): void
    {
        $tracked = (int) self::forVariant($variantId)->orderBy('id')->lockForUpdate()
            ->get(['remaining_quantity'])->sum('remaining_quantity');
        if ($tracked > $stock) {
            throw ValidationException::withMessages([
                'stock' => 'Tồn kho và số lượng theo lô không khớp. Hãy kiểm tra lại biến thể.',
            ]);
        }

        if ($tracked < $stock) {
            $isDemo = DB::table('stock_receipt_items')
                ->join('stock_receipts', 'stock_receipts.id', '=', 'stock_receipt_items.stock_receipt_id')
                ->where('product_variant_id', $variantId)->where('stock_receipts.is_demo', true)->exists();

            self::add($variantId, $stock - $tracked, $referenceCost, 'opening', isDemo: $isDemo);
        }
    }

    public static function receive(int $variantId, int $receiptItemId, int $quantity, int $unitCost): void
    {
        self::add($variantId, $quantity, $unitCost, 'receipt', $receiptItemId);
    }

    public static function issue(int $variantId, int $orderItemId, int $quantity): array
    {
        $remaining = $quantity;
        $total = BigDecimal::zero();
        $hasCost = true;
        $isDemo = false;

        foreach (self::forVariant($variantId)->where('remaining_quantity', '>', 0)->orderBy('id')->lockForUpdate()->get() as $lot) {
            $issued = min($remaining, $lot->remaining_quantity);
            DB::table('order_item_allocations')->insert([
                'order_item_id' => $orderItemId,
                'inventory_lot_id' => $lot->id,
                'quantity' => $issued,
                'unit_cost' => $lot->unit_cost,
            ]);
            self::forVariant($variantId)->where('id', $lot->id)->decrement('remaining_quantity', $issued);
            $hasCost = $hasCost && $lot->unit_cost !== null;
            $isDemo = $isDemo || (bool) $lot->is_demo_cost;
            if ($lot->unit_cost !== null) {
                $total = $total->plus(BigDecimal::of($lot->unit_cost)->multipliedBy($issued));
            }
            $remaining -= $issued;
            if ($remaining === 0) {
                break;
            }
        }

        if ($remaining !== 0) {
            throw ValidationException::withMessages([
                'cart' => 'Số lượng còn lại theo lô không đủ. Hãy kiểm tra lại giỏ hàng.',
            ]);
        }

        return [
            'unit_cost' => $hasCost ? (string) $total->dividedBy($quantity, 4, RoundingMode::HalfUp) : null,
            'is_demo_cost' => $isDemo,
        ];
    }

    public static function restore(object $item): void
    {
        $allocations = DB::table('order_item_allocations')->where('order_item_id', $item->id)
            ->orderBy('inventory_lot_id')->get();

        if ($allocations->isEmpty()) {
            $unitCost = $item->unit_cost === null ? null : (string) $item->unit_cost;
            self::add($item->product_variant_id, $item->quantity, $unitCost, 'legacy_return', isDemo: (bool) $item->is_demo_cost);
            return;
        }

        foreach ($allocations as $allocation) {
            self::forVariant($item->product_variant_id)->where('id', $allocation->inventory_lot_id)
                ->increment('remaining_quantity', $allocation->quantity);
        }
    }

    private static function forVariant(int $variantId): Builder
    {
        return DB::table('inventory_lots')->where('product_variant_id', $variantId);
    }

    private static function add(
        int $variantId,
        int $quantity,
        int|string|null $unitCost,
        string $source,
        ?int $receiptItemId = null,
        bool $isDemo = false,
    ): void {
        DB::table('inventory_lots')->insert([
            'product_variant_id' => $variantId,
            'stock_receipt_item_id' => $receiptItemId,
            'source' => $source,
            'remaining_quantity' => $quantity,
            'unit_cost' => $unitCost,
            'is_demo_cost' => $isDemo,
        ]);
    }
}
