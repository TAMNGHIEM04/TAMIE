<?php

namespace Database\Seeders;

use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Ramsey\Uuid\Uuid;
use RuntimeException;

class TamieBusinessDemoSeeder extends Seeder
{
    private const SUPPORT_EMAIL = 'support@demo.tamie.example';
    private const TIMEZONE = 'Asia/Ho_Chi_Minh';
    private const MONTH_COUNTS = [20, 23, 26, 29, 34, 18];
    private const LAST_MONTH_STATUSES = [
        'completed', 'completed', 'cancelled', 'completed', 'completed', 'shipping',
        'confirmed', 'pending', 'shipping', 'pending', 'confirmed', 'shipping',
        'pending', 'confirmed', 'pending', 'shipping', 'confirmed', 'pending',
    ];

    public function run(): void
    {
        $summary = DB::transaction(function () {
            $support = DB::table('users')->where('email', self::SUPPORT_EMAIL)->where('role', 'admin')
                ->lockForUpdate()->first();
            if ($support === null) {
                throw new RuntimeException('Không tìm thấy tài khoản đánh dấu bộ dữ liệu demo TAMIE.');
            }
            if (DB::table('stock_receipts')->where('user_id', $support->id)->where('is_demo', true)->exists()) {
                return null;
            }

            $products = $this->originalProducts($support->created_at);
            $orders = $this->originalOrders($products, $support->created_at);
            $fixtures = $this->prepareData($products, $orders);

            foreach ($fixtures['prices'] as $productId => $price) {
                DB::table('products')->where('id', $productId)->whereNull('purchase_price')
                    ->update(['purchase_price' => $price]);
            }
            foreach ($fixtures['costs'] as $itemId => $cost) {
                DB::table('order_items')->where('id', $itemId)->whereNull('unit_cost')
                    ->update(['unit_cost' => $cost, 'is_demo_cost' => true]);
            }
            foreach ($fixtures['receipts'] as $receipt) {
                $items = $receipt['items'];
                unset($receipt['items']);
                $receiptId = DB::table('stock_receipts')->insertGetId([
                    ...$receipt, 'user_id' => $support->id, 'is_demo' => true,
                ]);
                DB::table('stock_receipt_items')->insert(array_map(
                    fn (array $item) => ['stock_receipt_id' => $receiptId, ...$item],
                    $items,
                ));
            }

            return $fixtures;
        }, 3);

        if ($summary === null) {
            $this->command?->info('Bộ dữ liệu thống kê demo TAMIE đã được nạp trước đó.');

            return;
        }

        $this->command?->info(sprintf(
            'Đã bổ sung %d giá nhập, %d đơn có giá vốn mô phỏng (%d dòng hàng) và %d phiếu nhập mô phỏng.',
            count($summary['prices']), $summary['order_count'], count($summary['costs']), count($summary['receipts']),
        ));
    }

    private function originalProducts(string $stamp): array
    {
        $catalog = json_decode(file_get_contents(__DIR__.'/tamie-demo/catalog.json'), true, 512, JSON_THROW_ON_ERROR);
        $covers = collect($catalog)->flatMap(fn (array $group) => array_map(
            fn (array $product) => $product['images'][0]['file'],
            $group['products'],
        ))->all();
        $stored = DB::table('products')->where('created_at', $stamp)->whereIn('image', $covers)
            ->orderBy('id')->lockForUpdate()->get()->groupBy('image');
        $variants = DB::table('product_variants')->where('created_at', $stamp)
            ->whereIn('product_id', $stored->flatten(1)->pluck('id'))
            ->orderBy('id')->get()->groupBy('product_id');
        $products = [];

        foreach ($catalog as $group) {
            foreach ($group['products'] as $fixture) {
                $matches = $stored->get($fixture['images'][0]['file'], collect());
                if ($matches->count() !== 1) {
                    throw new RuntimeException('Không nhận diện duy nhất sản phẩm demo: '.$fixture['name']);
                }
                $product = $matches->first();
                $storedVariants = $variants->get($product->id, collect())->values();
                $index = count($products);
                $original = [];
                foreach ($fixture['colors'] as $color) {
                    foreach ($fixture['sizes'] ?? $group['sizes'] as $sizeIndex => $size) {
                        $offset = count($original);
                        $variant = $storedVariants->get($offset);
                        if ($variant === null || $variant->size !== $size || $variant->color !== $color) {
                            throw new RuntimeException('Không khớp biến thể gốc của '.$fixture['name']);
                        }
                        $original[] = [
                            'id' => $variant->id, 'size' => $size, 'color' => $color,
                            'stock' => 10 + ($index * 7 + $sizeIndex * 11 + $offset * 3) % 23,
                        ];
                    }
                }

                $products[] = [
                    'id' => $product->id, 'name' => $fixture['name'], 'price' => $fixture['price'],
                    'purchase_price' => $product->purchase_price, 'variants' => $original,
                ];
            }
        }

        return $products;
    }

    private function originalOrders(array $products, string $stamp): Collection
    {
        $profiles = (require __DIR__.'/tamie-demo/people.php')['customers'];
        $customers = DB::table('users')->where('created_at', $stamp)->where('role', 'customer')
            ->where('email', 'like', 'khach%@demo.tamie.example')->get(['id', 'email'])->keyBy('email');
        $orders = DB::table('orders')->whereIn('user_id', $customers->pluck('id'))
            ->where('recipient_phone', 'like', '00000000%')
            ->orderBy('created_at')->orderBy('id')->lockForUpdate()->get();
        if ($orders->count() !== array_sum(self::MONTH_COUNTS)) {
            throw new RuntimeException('Số đơn khớp dấu hiệu demo khác bộ gốc. Hãy kiểm tra dữ liệu trước khi nạp.');
        }
        $items = DB::table('order_items')->whereIn('order_id', $orders->pluck('id'))
            ->orderBy('id')->get()->groupBy('order_id');
        $firstMonth = CarbonImmutable::parse($stamp, config('app.timezone'))->setTimezone(self::TIMEZONE)
            ->addDay()->startOfMonth();
        $sequence = 0;

        // Match the original schedule, customer details and line contents before allowing any updates.
        foreach (self::MONTH_COUNTS as $monthIndex => $count) {
            $month = $firstMonth->addMonths($monthIndex);
            $window = (int) $month->diffInMinutes($month->endOfMonth());
            $minimumWindow = 0;
            $maximumWindow = $window;

            for ($index = 0; $index < $count; $index++, $sequence++) {
                $order = $orders[$sequence];
                $offset = ($sequence * 13 + intdiv($sequence, 30) * 3) % count($profiles);
                [$name, $street, $city] = $profiles[$offset];
                $number = str_pad((string) ($offset + 1), 2, '0', STR_PAD_LEFT);
                $customer = $customers->get("khach{$number}@demo.tamie.example");
                $created = CarbonImmutable::parse($order->created_at, config('app.timezone'))->setTimezone(self::TIMEZONE);
                $minute = (int) $month->diffInMinutes($created);
                if ($customer?->id !== $order->user_id || $order->recipient_name !== $name
                    || $order->recipient_phone !== '00000000'.$number || $order->shipping_address !== $street.', '.$city
                    || $order->payment_method !== ($sequence % 8 < 5 ? 'cod' : 'bank_transfer')
                    || $created->format('Y-m') !== $month->format('Y-m') || $created->second !== 0
                    || ($monthIndex < 5 && $minute !== (int) (($index + 0.25) * $window / $count))) {
                    throw new RuntimeException('Không khớp thông tin gốc của đơn demo #'.$order->id);
                }

                $minimumWindow = max($minimumWindow, (int) ceil($minute * $count / ($index + 0.25)));
                $maximumWindow = min($maximumWindow, (int) ceil(($minute + 1) * $count / ($index + 0.25)) - 1);
                $order->original_status = $monthIndex === 5
                    ? self::LAST_MONTH_STATUSES[$index]
                    : (in_array($index, [4, 16], true) ? 'cancelled' : 'completed');
                $order->lines = $items->get($order->id, collect());
                $this->checkOrderLines($order, $products, $sequence);
            }

            if ($monthIndex === 5 && $minimumWindow > $maximumWindow) {
                throw new RuntimeException('Thời gian các đơn cuối bộ demo không khớp lịch sinh dữ liệu gốc.');
            }
        }

        return $orders;
    }

    private function checkOrderLines(object $order, array $products, int $sequence): void
    {
        $count = $sequence % 9 === 0 ? 3 : ($sequence % 4 === 0 ? 2 : 1);
        $total = 0;

        if ($order->lines->count() !== $count) {
            throw new RuntimeException('Không khớp số dòng của đơn demo #'.$order->id);
        }

        foreach ($order->lines as $index => $item) {
            $product = $products[($sequence * 17 + $index * 23) % count($products)];
            $variant = $product['variants'][($sequence + intdiv($sequence, 80) + $index) % count($product['variants'])];
            $quantity = ($sequence + $index) % 17 === 0 ? 2 : 1;

            if ($item->product_variant_id !== $variant['id'] || $item->product_name !== $product['name']
                || $item->size !== $variant['size'] || $item->color !== $variant['color']
                || $item->unit_price !== $product['price'] || $item->quantity !== $quantity) {
                throw new RuntimeException('Không khớp dòng hàng gốc của đơn demo #'.$order->id);
            }
            $total += $item->unit_price * $item->quantity;
        }

        if ($order->total_amount !== $total) {
            throw new RuntimeException('Không khớp tổng tiền gốc của đơn demo #'.$order->id);
        }
    }

    private function prepareData(array $products, Collection $orders): array
    {
        $productIds = array_column($products, 'id');
        $protected = DB::table('stock_receipts')->whereIn('product_id', $productIds)->pluck('product_id')
            ->merge(DB::table('order_items')->join('product_variants', 'product_variants.id', '=', 'order_items.product_variant_id')
                ->whereIn('product_variants.product_id', $productIds)->whereNotIn('order_items.order_id', $orders->pluck('id'))
                ->distinct()->pluck('product_variants.product_id'))
            ->flip();
        $prices = [];
        $byProduct = [];
        $byVariant = [];

        foreach ($products as $index => $product) {
            $productId = $product['id'];
            $byProduct[$productId] = $product;
            foreach ($product['variants'] as $variant) {
                $byVariant[$variant['id']] = ['product_id' => $productId, ...$variant];
            }
            if ($product['purchase_price'] === null && ! $protected->has($productId)) {
                $prices[$productId] = intdiv($product['price'] * (48 + ($index * 7) % 17), 100_000) * 1_000;
            }
        }

        $costs = [];
        $groups = [];
        $consumed = [];
        $reservedForReceipts = [];
        $orderCount = 0;

        foreach ($orders as $order) {
            if ($order->original_status !== 'cancelled') {
                foreach ($order->lines as $item) {
                    $consumed[$item->product_variant_id][] = [$order->created_at, $item->quantity];
                }
            }

            if ($order->original_status !== 'completed' || $order->status !== 'completed'
                || ! $order->completed_at || $order->lines->contains(fn ($item) => $item->unit_cost !== null
                    || ! isset($prices[$byVariant[$item->product_variant_id]['product_id']]))) {
                continue;
            }

            $orderCount++;
            $created = CarbonImmutable::parse($order->created_at, config('app.timezone'));
            $month = $created->setTimezone(self::TIMEZONE)->format('Y-m');
            foreach ($order->lines as $item) {
                $variantId = $item->product_variant_id;
                $productId = $byVariant[$variantId]['product_id'];
                $costs[$item->id] = $prices[$productId];
                $groups[$month][$productId] ??= [
                    'received_at' => $created->subMinute()->toDateTimeString(),
                    'quantities' => [],
                ];
                $groups[$month][$productId]['quantities'][$variantId] =
                    ($groups[$month][$productId]['quantities'][$variantId] ?? 0) + $item->quantity;
                $reservedForReceipts[$variantId] = ($reservedForReceipts[$variantId] ?? 0) + $item->quantity;
            }
        }

        $receipts = [];
        $previousReceipts = [];
        foreach ($groups as $month => $entries) {
            foreach ($entries as $productId => $entry) {
                $lines = [];
                foreach ($entry['quantities'] as $variantId => $quantity) {
                    $variant = $byVariant[$variantId];
                    // Attribute part of the fixture's original stock to historical receipts.
                    $before = $variant['stock'] - $reservedForReceipts[$variantId] + ($previousReceipts[$variantId] ?? 0);
                    foreach ($consumed[$variantId] as [$when, $used]) {
                        if ($when >= $entry['received_at']) {
                            break;
                        }
                        $before -= $used;
                    }
                    if ($before < 0) {
                        throw new RuntimeException('Tồn mô phỏng không hợp lệ cho biến thể #'.$variantId);
                    }
                    $lines[] = [
                        'product_variant_id' => $variantId, 'size' => $variant['size'], 'color' => $variant['color'],
                        'quantity' => $quantity, 'stock_before' => $before, 'unit_price' => $prices[$productId],
                    ];
                    $previousReceipts[$variantId] = ($previousReceipts[$variantId] ?? 0) + $quantity;
                }
                $total = array_sum($entry['quantities']);
                $receipts[] = [
                    'confirmation_id' => Uuid::uuid5(Uuid::NAMESPACE_URL, "tamie-business-demo/receipt/$month/$productId")->toString(),
                    'product_id' => $productId, 'product_name' => $byProduct[$productId]['name'],
                    'total_quantity' => $total, 'total_amount' => $total * $prices[$productId],
                    'received_at' => $entry['received_at'], 'items' => $lines,
                ];
            }
        }

        if ($receipts === []) {
            throw new RuntimeException('Không tìm thấy đơn demo đủ điều kiện để tạo dữ liệu thống kê.');
        }

        return ['prices' => $prices, 'costs' => $costs, 'receipts' => $receipts, 'order_count' => $orderCount];
    }
}
