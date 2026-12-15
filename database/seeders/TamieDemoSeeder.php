<?php

namespace Database\Seeders;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

class TamieDemoSeeder extends Seeder
{
    private const SUPPORT_EMAIL = 'support@demo.tamie.example';

    public function run(): void
    {
        $isMySql = DB::connection()->getDriverName() === 'mysql';
        $lock = 'tamie-demo:'.sha1(DB::connection()->getDatabaseName());

        if ($isMySql && (int) DB::selectOne('SELECT GET_LOCK(?, 30) AS acquired', [$lock], false)->acquired !== 1) {
            throw new RuntimeException('Không lấy được khóa để nạp dữ liệu mẫu TAMIE.');
        }

        try {
            $customerPassword = Str::password(20, symbols: false);
            $created = DB::transaction(function () use ($customerPassword): bool {
                // The support account is committed in the same transaction as the entire fixture.
                if (DB::table('users')->where('email', self::SUPPORT_EMAIL)->exists()) {
                    return false;
                }

                $catalog = json_decode(
                    file_get_contents(__DIR__.'/tamie-demo/catalog.json'),
                    true,
                    flags: JSON_THROW_ON_ERROR
                );
                $this->checkCatalog($catalog);

                $now = CarbonImmutable::now('Asia/Ho_Chi_Minh')->subMinutes(15);
                $start = $now->startOfMonth()->subMonths(5)->subDay();
                $profiles = require __DIR__.'/tamie-demo/people.php';
                $customers = $this->customers($profiles['customers'], $start, $customerPassword);
                $products = $this->catalog($catalog, $start);
                $this->orders($customers, $products, $now);

                $support = $this->account(self::SUPPORT_EMAIL, 'TAMIE · Tư vấn mẫu', 'admin', $start);
                $this->conversations($customers, $support, $profiles['conversations'], $now);

                return true;
            }, 3);
        } finally {
            if ($isMySql) {
                DB::selectOne('SELECT RELEASE_LOCK(?)', [$lock], false);
            }
        }

        $this->command?->info($created
            ? 'Đã nạp bộ dữ liệu mẫu TAMIE.'
            : 'Bộ dữ liệu mẫu TAMIE đã được nạp trước đó.');

        if ($created && app()->isLocal()) {
            $this->command?->line('Tài khoản khách demo: khach01@demo.tamie.example');
            $this->command?->line('Mật khẩu khách demo: '.$customerPassword);
        }
    }

    private function checkCatalog(array $catalog): void
    {
        if (count($catalog) !== 8 || array_sum(array_map(fn ($group) => count($group['products']), $catalog)) !== 80) {
            throw new RuntimeException('Danh mục mẫu phải có 8 nhóm và 80 sản phẩm.');
        }

        foreach ($catalog as $group) {
            foreach ($group['products'] as $product) {
                $pictures = $product['images'];
                if (count($pictures) < 2 || count($pictures) > 4) {
                    throw new RuntimeException('Số ảnh không hợp lệ: '.$product['name']);
                }
                foreach ($pictures as $picture) {
                    $image = public_path('images/'.$picture['file']);
                    if (! is_file($image) || getimagesize($image) === false) {
                        throw new RuntimeException('Thiếu ảnh hoặc ảnh lỗi: '.$picture['file']);
                    }
                }
            }
        }
    }

    private function customers(array $profiles, CarbonImmutable $start, string $customerPassword): array
    {
        $customers = [];
        foreach ($profiles as $index => [$name, $street, $city]) {
            $number = str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT);
            $customer = $this->account(
                "khach{$number}@demo.tamie.example",
                $name,
                'customer',
                $start,
                $index === 0 ? $customerPassword : null
            );
            $customers[] = [
                'user_id' => $customer->id,
                'recipient_name' => $name,
                'recipient_phone' => '00000000'.$number,
                'shipping_address' => $street.', '.$city,
            ];
        }

        return $customers;
    }

    private function account(
        string $email,
        string $name,
        string $role,
        CarbonImmutable $start,
        ?string $password = null
    ): User {
        return User::factory()->create([
            'email' => $email,
            'name' => $name,
            'role' => $role,
            'password' => $password ?? Str::random(40),
            'remember_token' => null,
            'email_verified_at' => $this->timestamp($start),
            'created_at' => $this->timestamp($start),
            'updated_at' => $this->timestamp($start),
        ]);
    }

    private function catalog(array $catalog, CarbonImmutable $start): array
    {
        $stamp = ['created_at' => $this->timestamp($start), 'updated_at' => $this->timestamp($start)];
        $products = [];

        foreach ($catalog as $group) {
            $category = DB::table('categories')->where('name', $group['name'])->first();
            $categoryId = $category->id ?? DB::table('categories')->insertGetId(['name' => $group['name'], ...$stamp]);

            foreach ($group['products'] as $fixture) {
                $images = array_column($fixture['images'], 'file');
                $id = DB::table('products')->insertGetId([
                    'category_id' => $categoryId,
                    'name' => $fixture['name'],
                    'price' => $fixture['price'],
                    'description' => $fixture['description'],
                    'image' => array_shift($images),
                    ...$stamp,
                ]);

                DB::table('product_images')->insert(array_map(
                    fn ($image) => ['product_id' => $id, 'filename' => $image, ...$stamp],
                    $images
                ));

                $variants = [];
                foreach ($fixture['colors'] as $color) {
                    foreach ($fixture['sizes'] ?? $group['sizes'] as $sizeIndex => $size) {
                        $stock = 10 + (count($products) * 7 + $sizeIndex * 11 + count($variants) * 3) % 23;
                        $variant = ['product_id' => $id, 'color' => $color, 'size' => $size, 'stock' => $stock];
                        $variants[] = ['id' => DB::table('product_variants')->insertGetId([...$variant, ...$stamp]), ...$variant];
                    }
                }

                $products[] = [
                    'id' => $id,
                    'name' => $fixture['name'],
                    'price' => $fixture['price'],
                    'variants' => $variants,
                    'review_notes' => $fixture['review_notes'],
                ];
            }
        }

        return $products;
    }

    private function orders(array $customers, array $products, CarbonImmutable $now): void
    {
        $reviewQueue = [];
        $sequence = 0;
        $lastMonth = $now->startOfMonth();

        foreach ([20, 23, 26, 29, 34, 18] as $monthIndex => $count) {
            $month = $lastMonth->subMonths(5 - $monthIndex);
            $window = (int) $month->diffInMinutes($monthIndex === 5 ? $now : $month->endOfMonth());

            for ($index = 0; $index < $count; $index++, $sequence++) {
                // Space orders throughout the month and leave room before the current time.
                $created = $month->addMinutes((int) (($index + 0.25) * $window / $count));
                $gap = (int) ($window / $count);
                $status = $monthIndex === 5
                    ? ['completed', 'completed', 'cancelled', 'completed', 'completed', 'shipping',
                        'confirmed', 'pending', 'shipping', 'pending', 'confirmed', 'shipping',
                        'pending', 'confirmed', 'pending', 'shipping', 'confirmed', 'pending'][$index]
                    : (in_array($index, [4, 16], true) ? 'cancelled' : 'completed');

                $customer = $customers[($sequence * 13 + intdiv($sequence, 30) * 3) % count($customers)];
                $method = $sequence % 8 < 5 ? 'cod' : 'bank_transfer';
                $items = $this->orderItems($products, $sequence);
                $delivered = $created->addDays(2 + $sequence % 4)->min($now->subHour())->max($created);
                $orderId = $this->insertOrder($customer, $items, $method, $status, $created, $gap, $delivered);

                if ($status === 'completed') {
                    $reviewQueue[] = [
                        'order_id' => $orderId,
                        'user_id' => $customer['user_id'],
                        'items' => $items,
                        'date' => $delivered->addHours(24 + $sequence % 72)->min($now),
                    ];
                }
            }
        }

        $this->reviews($reviewQueue);
    }

    private function orderItems(array $products, int $sequence): array
    {
        $items = [];
        $count = $sequence % 9 === 0 ? 3 : ($sequence % 4 === 0 ? 2 : 1);

        for ($line = 0; $line < $count; $line++) {
            $product = $products[($sequence * 17 + $line * 23) % count($products)];
            $variant = $product['variants'][($sequence + intdiv($sequence, 80) + $line) % count($product['variants'])];
            $items[] = [
                'product_id' => $product['id'],
                'product_variant_id' => $variant['id'],
                'product_name' => $product['name'],
                'size' => $variant['size'],
                'color' => $variant['color'],
                'unit_price' => $product['price'],
                'quantity' => ($sequence + $line) % 17 === 0 ? 2 : 1,
                'review_notes' => $product['review_notes'],
            ];
        }

        return $items;
    }

    private function insertOrder(
        array $customer,
        array $items,
        string $method,
        string $status,
        CarbonImmutable $created,
        int $gap,
        CarbonImmutable $delivered
    ): int {
        $elapsed = match ($status) {
            'pending' => 0,
            'confirmed' => min(80, intdiv($gap, 4)),
            'cancelled' => min(160, intdiv($gap, 3)),
            'shipping' => min(840, intdiv($gap, 2)),
            'completed' => (int) $created->diffInMinutes($delivered),
        };
        $updated = $this->timestamp($created->addMinutes($elapsed));
        $reported = $method === 'bank_transfer' ? $this->timestamp($created) : null;
        $verified = $reported !== null && in_array($status, ['confirmed', 'shipping', 'completed'], true)
            ? $this->timestamp($created->addMinutes(min($elapsed, 80, intdiv($gap, 4))))
            : null;
        $shipping = [
            ...$customer,
            'total_amount' => array_sum(array_map(fn ($item) => $item['unit_price'] * $item['quantity'], $items)),
        ];

        $orderId = DB::table('orders')->insertGetId([
            ...$shipping,
            'payment_method' => $method,
            'status' => $status,
            'transfer_reported_at' => $reported,
            'transfer_verified_at' => $verified,
            'completed_at' => $status === 'completed' ? $updated : null,
            'created_at' => $this->timestamp($created),
            'updated_at' => $updated,
        ]);

        foreach ($items as $item) {
            unset($item['product_id'], $item['review_notes']);
            DB::table('order_items')->insert(['order_id' => $orderId, ...$item]);

            if ($status !== 'cancelled') {
                $affected = DB::table('product_variants')
                    ->where('id', $item['product_variant_id'])
                    ->where('stock', '>=', $item['quantity'])
                    ->decrement('stock', $item['quantity'], ['updated_at' => $this->timestamp($created)]);

                if ($affected !== 1) {
                    throw new RuntimeException('Không đủ tồn kho cho đơn mẫu #'.$orderId);
                }
            }
        }

        if ($reported !== null) {
            // Confirmed transfer checkouts retain the reservation header but release its items.
            DB::table('checkout_reservations')->insert([
                ...$shipping,
                'order_id' => $orderId,
                'expires_at' => $this->timestamp($created->addMinutes(10)),
            ]);
        }

        return $orderId;
    }

    private function reviews(array $orders): void
    {
        $reviews = [];

        foreach ($orders as $index => $order) {
            $reviewedBefore = intdiv($index * 92, count($orders));
            if ($reviewedBefore === intdiv(($index + 1) * 92, count($orders))) {
                continue;
            }
            $reviews[] = $this->review($order, $order['items'][0], $index);
        }

        $multiItemOrders = array_values(array_filter($orders, fn ($order) => count($order['items']) > 1));
        for ($index = 0; $index < 8; $index++) {
            $order = $multiItemOrders[intdiv($index * count($multiItemOrders), 8)];
            $review = $this->review($order, $order['items'][1], 100 + $index);
            $review['comment'] = 'Mình đặt mẫu này cùng một món khác trong đơn. '.$review['comment'];
            $reviews[] = $review;
        }

        DB::table('reviews')->insert($reviews);
    }

    private function review(array $order, array $item, int $index): array
    {
        [$detail, $caveat] = $item['review_notes'];
        $color = mb_strtolower($item['color']);
        $comment = match ($index % 7) {
            0 => "Mình chọn màu {$color}. {$detail} Hàng được gói gọn, mở ra dùng ngay.",
            1 => "{$detail} {$caveat}",
            2 => "Nhận đúng màu {$color} và cỡ {$item['size']}. {$detail}",
            3 => "Mình mua để dùng hằng tuần. {$detail} {$caveat}",
            4 => "{$caveat} Bù lại, màu {$color} dễ phối với đồ mình có sẵn.",
            5 => "Đã thử với hai bộ đồ ở nhà. {$detail} Cảm giác xứng với giá.",
            6 => "Lúc mở gói mình có kiểm tra kỹ. {$detail} Màu {$color} giống ảnh mình xem trước khi đặt.",
        };
        $date = $this->timestamp($order['date']);

        return [
            'order_id' => $order['order_id'],
            'user_id' => $order['user_id'],
            'product_id' => $item['product_id'],
            'comment' => $comment,
            'created_at' => $date,
            'updated_at' => $date,
        ];
    }

    private function conversations(array $customers, User $support, array $scripts, CarbonImmutable $now): void
    {
        foreach ($scripts as $index => $lines) {
            $customerId = $customers[$index]['user_id'];
            $started = $now->subDays(21 - $index)->setTime(9 + $index % 8, 10 + $index % 20);
            $conversation = DB::table('conversations')->insertGetId([
                'customer_id' => $customerId,
                'created_at' => $this->timestamp($started),
                'updated_at' => $this->timestamp($started->addMinutes(54)),
            ]);

            foreach ($lines as $line => $body) {
                $at = $this->timestamp($started->addMinutes([0, 7, 18, 33, 54][$line]));
                DB::table('messages')->insert([
                    'conversation_id' => $conversation,
                    'sender_id' => $line % 2 === 0 ? $customerId : $support->id,
                    'body' => $body,
                    'created_at' => $at,
                    'updated_at' => $at,
                ]);
            }
        }
    }

    private function timestamp(CarbonImmutable $date): string
    {
        return $date->setTimezone(config('app.timezone'))->toDateTimeString();
    }
}
