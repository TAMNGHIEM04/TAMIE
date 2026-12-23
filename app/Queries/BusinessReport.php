<?php

namespace App\Queries;

use Brick\Math\BigDecimal;
use Brick\Math\RoundingMode;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class BusinessReport
{
    public const TIMEZONE = 'Asia/Ho_Chi_Minh';

    public static function build(CarbonImmutable $from, CarbonImmutable $to, string $group): array
    {
        $storageTimezone = config('app.timezone');
        $start = $from->startOfDay()->setTimezone($storageTimezone)->toDateTimeString();
        $end = $to->addDay()->startOfDay()->setTimezone($storageTimezone)->toDateTimeString();
        $periodFormat = $group === 'month' ? 'Y-m' : 'Y-m-d';
        $periodKey = static fn (string $date) => CarbonImmutable::parse($date, $storageTimezone)
            ->setTimezone(self::TIMEZONE)->format($periodFormat);

        return DB::transaction(function () use ($start, $end, $periodKey) {
            $periods = [];
            $allocations = DB::table('order_item_allocations')->select('order_item_id')
                ->selectRaw('COUNT(*) AS lot_count, COUNT(unit_cost) AS priced_lots, SUM(quantity * unit_cost) AS lot_cost')
                ->groupBy('order_item_id');
            $itemCost = 'CASE WHEN allocation_costs.lot_count IS NULL THEN order_items.quantity * order_items.unit_cost'
                .' WHEN allocation_costs.lot_count = allocation_costs.priced_lots THEN allocation_costs.lot_cost END';

            $completed = self::within(DB::table('orders'), 'orders.completed_at', $start, $end)
                ->where('orders.status', 'completed')
                ->leftJoin('order_items', 'order_items.order_id', '=', 'orders.id')
                ->leftJoinSub($allocations, 'allocation_costs', 'allocation_costs.order_item_id', '=', 'order_items.id')
                ->select('orders.id', 'orders.completed_at', 'orders.payment_method', 'orders.total_amount')
                ->selectRaw("COUNT(order_items.id) AS item_count, COUNT($itemCost) AS priced_items")
                ->selectRaw("SUM($itemCost) AS item_cost, MAX(order_items.is_demo_cost) AS demo_cost")
                ->groupBy('orders.id', 'orders.completed_at', 'orders.payment_method', 'orders.total_amount');

            foreach ($completed->cursor() as $order) {
                $key = $periodKey($order->completed_at);
                $periods[$key] ??= self::emptyPeriod();
                $periods[$key]['order_count']++;
                $periods[$key]['revenue'] += $order->total_amount;

                if ($order->payment_method === 'cod') {
                    $periods[$key]['cod_received'] += $order->total_amount;
                }

                if ($order->item_count > 0 && $order->item_count === $order->priced_items) {
                    $periods[$key]['priced_orders']++;
                    $periods[$key]['demo_cost_orders'] += (int) $order->demo_cost;
                    $periods[$key]['priced_revenue'] += $order->total_amount;
                    $periods[$key]['known_cost'] = $periods[$key]['known_cost']->plus((string) $order->item_cost);
                }
            }

            $transfers = DB::table('orders')->where('payment_method', 'bank_transfer')->whereNotNull('transfer_verified_at');
            $transferAmount = 'COALESCE(transfer_received_amount, total_amount)';
            $sources = [
                'purchases' => [DB::table('stock_receipts')->select('is_demo'), 'received_at', 'total_amount'],
                'qr_received' => [clone $transfers, 'transfer_verified_at', $transferAmount],
                'refunds' => [$transfers->where('status', 'cancelled'), 'refunded_at', $transferAmount],
            ];

            foreach ($sources as $metric => [$query, $dateColumn, $amount]) {
                $events = self::within($query, $dateColumn, $start, $end)
                    ->addSelect($dateColumn.' as occurred_at')->selectRaw($amount.' AS amount');

                foreach ($events->cursor() as $event) {
                    $key = $periodKey($event->occurred_at);
                    $periods[$key] ??= self::emptyPeriod();
                    $periods[$key][$metric] += $event->amount;
                    if ($metric === 'purchases' && $event->is_demo) {
                        $periods[$key]['demo_purchases'] += $event->amount;
                    }
                }
            }

            ksort($periods);
            $summary = self::emptyPeriod();
            foreach ($periods as $period) {
                foreach ($period as $metric => $value) {
                    $summary[$metric] = $metric === 'known_cost'
                        ? $summary[$metric]->plus($value)
                        : $summary[$metric] + $value;
                }
            }

            return [
                'summary' => self::withTotals($summary),
                'periods' => array_map(self::withTotals(...), $periods),
            ];
        });
    }

    private static function within(Builder $query, string $column, string $start, string $end): Builder
    {
        return $query->where($column, '>=', $start)->where($column, '<', $end);
    }

    private static function emptyPeriod(): array
    {
        return [
            'order_count' => 0,
            'priced_orders' => 0,
            'demo_cost_orders' => 0,
            'revenue' => 0,
            'priced_revenue' => 0,
            'known_cost' => BigDecimal::zero(),
            'purchases' => 0,
            'demo_purchases' => 0,
            'cod_received' => 0,
            'qr_received' => 0,
            'refunds' => 0,
        ];
    }

    private static function withTotals(array $period): array
    {
        $canCalculateCost = $period['order_count'] === 0 || $period['priced_orders'] > 0;
        $period['missing_cost_orders'] = $period['order_count'] - $period['priced_orders'];
        $period['cost'] = $canCalculateCost ? (string) $period['known_cost']->toScale(0, RoundingMode::HalfUp) : null;
        $period['gross_profit'] = $canCalculateCost
            ? (string) BigDecimal::of($period['priced_revenue'])->minus($period['cost'])
            : null;
        $period['cash_in'] = $period['cod_received'] + $period['qr_received'];
        $period['cash_out'] = $period['purchases'] + $period['refunds'];
        $period['net_cash'] = $period['cash_in'] - $period['cash_out'];
        unset($period['known_cost']);

        return $period;
    }
}
