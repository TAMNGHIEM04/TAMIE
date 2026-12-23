<?php

namespace App\Queries;

use Brick\Math\BigDecimal;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OrderItems
{
    public static function forOrder(int $orderId, bool $includeCost = false): Collection
    {
        $items = self::withCoverImage()
            ->where('order_items.order_id', $orderId)
            ->select('order_items.product_name', 'order_items.size', 'order_items.color',
                'order_items.unit_price', 'order_items.quantity', 'products.image');

        if (! $includeCost) {
            return $items->get();
        }

        $items = $items->addSelect('order_items.id', 'order_items.unit_cost', 'order_items.is_demo_cost')->get();
        if ($items->isEmpty()) {
            return $items;
        }

        $allocations = DB::table('order_item_allocations as allocation')
            ->join('inventory_lots as lot', 'lot.id', '=', 'allocation.inventory_lot_id')
            ->leftJoin('stock_receipt_items as receipt_item', 'receipt_item.id', '=', 'lot.stock_receipt_item_id')
            ->whereIn('allocation.order_item_id', $items->pluck('id'))
            ->orderBy('allocation.id')
            ->get(['allocation.order_item_id', 'allocation.quantity', 'allocation.unit_cost', 'lot.id as lot_id',
                'lot.source', 'receipt_item.stock_receipt_id'])
            ->groupBy('order_item_id');

        foreach ($items as $item) {
            $item->lot_allocations = $allocations->get($item->id, collect());
            $total = BigDecimal::zero();
            $hasCompleteCost = $item->lot_allocations->isNotEmpty();

            foreach ($item->lot_allocations as $allocation) {
                if ($allocation->unit_cost === null) {
                    $hasCompleteCost = false;
                    $allocation->line_cost = null;
                    continue;
                }

                $allocation->line_cost = BigDecimal::of($allocation->unit_cost)->multipliedBy($allocation->quantity);
                $total = $total->plus($allocation->line_cost);
            }

            $item->lot_total_cost = $hasCompleteCost ? $total : null;
        }

        return $items;
    }

    public static function previewsForOrders(Collection $orderIds, int $limit = 2): Collection
    {
        if ($orderIds->isEmpty()) {
            return collect();
        }

        return self::withCoverImage()
            ->whereIn('order_items.order_id', $orderIds)
            ->select(
                'order_items.order_id',
                'order_items.product_variant_id',
                'order_items.product_name',
                'products.id as product_id',
                'products.image'
            )
            ->get()
            ->groupBy('order_id')
            ->map(function (Collection $items) use ($limit) {
                $products = $items->unique(fn ($item) => $item->product_id !== null
                    ? 'product:' . $item->product_id
                    : 'variant:' . $item->product_variant_id);

                return [
                    'items' => $products->take($limit),
                    'remaining' => max(0, $products->count() - $limit),
                ];
            });
    }

    private static function withCoverImage(): Builder
    {
        return DB::table('order_items')
            ->leftJoin('product_variants', 'product_variants.id', '=', 'order_items.product_variant_id')
            ->leftJoin('products', 'products.id', '=', 'product_variants.product_id')
            ->orderBy('order_items.id');
    }
}
