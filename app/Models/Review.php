<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Review extends Model
{
    use SoftDeletes;

    public static function alreadySubmittedForOrder(int $orderId): bool
    {
        return self::withTrashed()
            ->where('order_id', $orderId)
            ->exists();
    }
}