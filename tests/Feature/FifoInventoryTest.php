<?php

namespace Tests\Feature;

use App\Models\User;
use App\Queries\BusinessReport;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class FifoInventoryTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $customer;
    private int $product;
    private int $variant;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->customer = User::factory()->create(['role' => 'customer']);
        $category = DB::table('categories')->insertGetId(['name' => 'Áo khoác']);
        $this->product = DB::table('products')->insertGetId([
            'category_id' => $category,
            'name' => 'Áo khoác',
            'price' => 180000,
            'purchase_price' => 100000,
        ]);
        $this->variant = DB::table('product_variants')->insertGetId([
            'product_id' => $this->product, 'size' => '2XL', 'color' => 'Be', 'stock' => 0,
        ]);
    }

    public function test_receipts_keep_their_own_prices_and_completed_order_uses_fifo_cost(): void
    {
        $this->receive(10, 100000);
        $this->receive(15, 120000);
        $this->assertSame([100000, 120000], DB::table('stock_receipt_items')->orderBy('id')->pluck('unit_price')->all());
        $this->assertDatabaseHas('products', ['id' => $this->product, 'purchase_price' => 100000]);

        $order = $this->placeOrder(12);
        $this->assertBalances([0, 13]);
        $this->assertSame([10, 2], DB::table('order_item_allocations')->orderBy('id')->pluck('quantity')->all());

        foreach (['pending', 'confirmed', 'shipping'] as $status) {
            $this->actingAs($this->admin)->patch(route('admin.orders.advance', [$order, $status]))
                ->assertSessionHasNoErrors();
        }

        $this->assertDatabaseHas('orders', ['id' => $order, 'status' => 'completed']);
        $this->receive(5, 200000);

        $today = CarbonImmutable::now(BusinessReport::TIMEZONE)->startOfDay();
        $summary = BusinessReport::build($today, $today, 'day')['summary'];
        $this->assertSame(2160000, $summary['revenue']);
        $this->assertSame('1240000', $summary['cost']);
        $this->assertSame('920000', $summary['gross_profit']);
        $this->assertSame(3800000, $summary['purchases']);
    }

    public function test_qr_allocates_only_when_order_is_created_and_cancel_restores_lots_once(): void
    {
        $this->receive(10, 100000);
        $this->receive(15, 120000);
        $this->placeOrder(12, 'bank_transfer');
        $this->assertDatabaseCount('order_item_allocations', 0);
        $this->assertBalances([10, 15]);

        $reservation = DB::table('checkout_reservations')->value('id');
        $url = route('checkout.transfer.confirm', $reservation);
        $this->post($url)->assertSessionHasNoErrors();
        $this->post($url)->assertRedirect();
        $this->assertDatabaseCount('orders', 1);
        $this->assertDatabaseCount('order_item_allocations', 2);
        $this->assertBalances([0, 13]);

        $order = DB::table('orders')->value('id');
        $this->get(route('orders.show', $order))->assertOk()->assertDontSee('Xem lô đã xuất');
        $receipts = DB::table('stock_receipts')->orderBy('id')->pluck('id');
        $this->actingAs($this->admin)->get(route('admin.orders.show', $order))->assertOk()
            ->assertSee('Xem lô đã xuất (2)')
            ->assertSee('Phiếu nhập #'.$receipts[0])->assertSee('Phiếu nhập #'.$receipts[1])
            ->assertSee('100.000 đ')->assertSee('120.000 đ')->assertSee('1.240.000 đ')
            ->assertDontSee('Đã hoàn tồn về các lô dưới đây.');
        $this->actingAs($this->customer);
        $this->patch('/orders/'.$order.'/cancel')->assertSessionHasNoErrors();
        $this->assertBalances([10, 15]);
        $this->patch('/orders/'.$order.'/cancel')->assertSessionHasErrors('cancel');
        $this->assertBalances([10, 15]);
        $this->actingAs($this->admin)->get(route('admin.orders.show', $order))->assertOk()
            ->assertSee('Xem lô đã xuất (2)')->assertSee('Đã hoàn tồn về các lô dưới đây.');
    }

    public function test_existing_stock_is_used_before_the_new_receipt_and_legacy_cancel_keeps_recorded_cost(): void
    {
        DB::table('product_variants')->where('id', $this->variant)->update(['stock' => 2]);
        $legacyOrder = DB::table('orders')->insertGetId([
            'user_id' => $this->customer->id, 'recipient_name' => 'Khách thử',
            'recipient_phone' => '0987654321', 'shipping_address' => 'Hà Nội',
            'payment_method' => 'cod', 'status' => 'pending', 'total_amount' => 180000,
        ]);
        DB::table('order_items')->insert([
            'order_id' => $legacyOrder, 'product_variant_id' => $this->variant,
            'product_name' => 'Áo khoác', 'size' => '2XL', 'color' => 'Be',
            'quantity' => 1, 'unit_price' => 180000, 'unit_cost' => '90000.1250',
        ]);

        $this->actingAs($this->admin)->get(route('admin.orders.show', $legacyOrder))->assertOk()
            ->assertSee('Dòng sản phẩm này chưa có dữ liệu xuất theo lô.');
        $this->actingAs($this->customer)->patch('/orders/'.$legacyOrder.'/cancel')->assertSessionHasNoErrors();
        $this->receive(4, 120000);
        $this->assertBalances([2, 1, 4]);
        $this->placeOrder(3);
        $this->assertBalances([0, 0, 4]);
        $this->assertDatabaseHas('order_item_allocations', ['quantity' => 1, 'unit_cost' => 90000.125]);
    }

    private function receive(int $quantity, int $price): void
    {
        $preview = $this->actingAs($this->admin)
            ->post(route('admin.products.stock-receipts.preview', $this->product), [
                'unit_price' => $price, 'quantities' => [$this->variant => $quantity],
            ])->assertOk()->assertViewHas('unitPrice', $price);

        $payload = ['confirmation' => $preview->viewData('confirmation')];
        $url = route('admin.products.stock-receipts.store', $this->product);
        $this->post($url, $payload)->assertSessionHasNoErrors();
        $this->post($url, $payload)->assertSessionHasNoErrors();
    }

    private function placeOrder(int $quantity, string $payment = 'cod'): ?int
    {
        DB::table('cart_items')->insert([
            'user_id' => $this->customer->id, 'product_variant_id' => $this->variant, 'quantity' => $quantity,
        ]);
        $this->actingAs($this->customer)->post('/checkout', [
            'recipient_name' => 'Khách thử', 'recipient_phone' => '0987654321',
            'shipping_address' => 'Hà Nội', 'payment_method' => $payment,
        ])->assertSessionHasNoErrors();

        return DB::table('orders')->max('id');
    }

    private function assertBalances(array $expected): void
    {
        $this->assertSame($expected, DB::table('inventory_lots')->orderBy('id')->pluck('remaining_quantity')->all());
        $this->assertDatabaseHas('product_variants', ['id' => $this->variant, 'stock' => array_sum($expected)]);
    }
}
