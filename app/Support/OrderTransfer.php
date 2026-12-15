<?php

namespace App\Support;

use Illuminate\Database\Query\Builder;

class OrderTransfer
{
    public const REFUND_STATUS_LABELS = [
        'pending_refund' => 'Chờ hoàn tiền',
        'refunded' => 'Đã hoàn tiền',
    ];

    public static function displayStatus(object $order): string
    {
        if ($order->payment_method === 'bank_transfer' && $order->status === 'cancelled') {
            if ($order->refunded_at !== null) {
                return 'refunded';
            }
            if ($order->transfer_verified_at !== null
                || ($order->transfer_reported_at !== null && $order->transfer_checked_at === null)) {
                return 'pending_refund';
            }
        }

        return $order->status;
    }

    public static function pendingRefunds(Builder $query): Builder
    {
        return $query->where('status', 'cancelled')->where(self::inRefundQueue(...));
    }

    public static function cancelledOutsideRefundQueue(Builder $query): Builder
    {
        return $query->where('status', 'cancelled')->whereNot(self::inRefundQueue(...));
    }

    private static function inRefundQueue(Builder $query): void
    {
        $query->where('payment_method', 'bank_transfer')
            ->whereNull('refunded_at')
            ->where(fn (Builder $payment) => $payment->whereNotNull('transfer_verified_at')
                ->orWhere(fn (Builder $unchecked) => $unchecked->whereNotNull('transfer_reported_at')
                    ->whereNull('transfer_checked_at')));
    }

    public static function cancelledStatus(object $order): ?string
    {
        if ($order->payment_method !== 'bank_transfer' || $order->status !== 'cancelled') {
            return null;
        }

        return match (true) {
            $order->refunded_at !== null => self::REFUND_STATUS_LABELS['refunded'],
            $order->transfer_verified_at !== null => self::REFUND_STATUS_LABELS['pending_refund'],
            $order->transfer_checked_at !== null => 'Chưa nhận tiền',
            $order->transfer_reported_at !== null => 'Cần đối soát',
            default => null,
        };
    }

    public static function receivedAmount(object $order): int|string|null
    {
        return $order->transfer_verified_at === null
            ? null
            : ($order->transfer_received_amount ?? $order->total_amount);
    }
}
