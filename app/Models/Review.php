<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class Review extends Model
{
    use SoftDeletes;

    public static function reviewableProductsForOrder(int $orderId): Builder
    {
        return DB::table('order_items')
            ->join('product_variants', 'product_variants.id', '=', 'order_items.product_variant_id')
            ->join('products', 'products.id', '=', 'product_variants.product_id')
            ->where('order_items.order_id', $orderId)
            ->whereNotExists(
                self::withTrashed()
                    ->selectRaw('1')
                    ->whereColumn('reviews.order_id', 'order_items.order_id')
                    ->whereColumn('reviews.product_id', 'products.id')
                    ->toBase()
            )
            ->select('products.id', 'products.name')
            ->distinct();
    }
}
