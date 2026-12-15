<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ProductVariant extends Model
{
    public static function availableStock(int $variantId, int $stock, bool $lockReservations = true): int
    {
        return max(0, $stock - self::reservedQuantity($variantId, $lockReservations));
    }

    public static function activeReservations(): Builder
    {
        return DB::table('checkout_reservation_items')->where('expires_at', '>', now());
    }

    public static function reservedQuantity(int $variantId, bool $lockReservations = true): int
    {
        $reservations = self::activeReservations()->where('product_variant_id', $variantId);

        if ($lockReservations) {
            // Stock writers also hold the variant row lock.
            return (int) $reservations->lockForUpdate()->pluck('quantity')->sum();
        }

        return (int) $reservations->sum('quantity');
    }
}
