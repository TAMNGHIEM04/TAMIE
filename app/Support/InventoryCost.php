<?php

namespace App\Support;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;

class InventoryCost
{
    public const SCALE = 4;

    public static function afterAddition(int $stock, ?string $average, int $quantity, ?string $unitCost): ?string
    {
        if ($unitCost === null || ($stock > 0 && $average === null)) {
            return null;
        }

        return (string) BigDecimal::of($average ?? '0')
            ->multipliedBy($stock)
            ->plus(BigDecimal::of($unitCost)->multipliedBy($quantity))
            ->dividedBy($stock + $quantity, self::SCALE, RoundingMode::HalfUp);
    }
}
