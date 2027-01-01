<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ProductVariant extends Model
{
    public static function availableStock(int $variantId, int $stock, bool $lockReservations = true): int
    {
        return self::unreservedStock($stock, self::reservedQuantity($variantId, $lockReservations));
    }

    public static function availableStocks(Collection $variants): Collection
    {
        if ($variants->isEmpty()) {
            return collect();
        }

        $reserved = self::activeReservations()
            ->whereIn('product_variant_id', $variants->pluck('id'))
            ->groupBy('product_variant_id')
            ->selectRaw('product_variant_id, SUM(quantity) AS reserved')
            ->pluck('reserved', 'product_variant_id');

        return $variants->mapWithKeys(fn ($variant) => [
            $variant->id => self::unreservedStock($variant->stock, (int) $reserved->get($variant->id, 0)),
        ]);
    }

    private static function unreservedStock(int $stock, int $reserved): int
    {
        return max(0, $stock - $reserved);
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
