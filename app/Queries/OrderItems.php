<?php

namespace App\Queries;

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

        if ($includeCost) {
            $items->addSelect('order_items.unit_cost', 'order_items.is_demo_cost');
        }

        return $items->get();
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
