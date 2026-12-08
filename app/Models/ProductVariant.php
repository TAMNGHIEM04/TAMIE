<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class ProductVariant extends Model
{
    public static function reservedQuantity(int $variantId): int
    {
        // Call while holding the variant row lock so all stock writers see the same holds.
        return (int) DB::table('checkout_reservation_items')
            ->where('product_variant_id', $variantId)
            ->where('expires_at', '>', now())
            ->lockForUpdate()
            ->pluck('quantity')
            ->sum();
    }
}
