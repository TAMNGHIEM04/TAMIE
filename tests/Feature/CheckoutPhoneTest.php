<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CheckoutPhoneTest extends TestCase
{
    use RefreshDatabase;

    private int $variant;

    protected function setUp(): void
    {
        parent::setUp();

        $customer = User::factory()->create(['role' => 'customer']);
        $category = DB::table('categories')->insertGetId(['name' => 'Áo']);
        $product = DB::table('products')->insertGetId([
            'category_id' => $category, 'name' => 'Áo khoác', 'price' => 200000,
        ]);
        $this->variant = DB::table('product_variants')->insertGetId([
            'product_id' => $product, 'size' => 'M', 'color' => 'Be', 'stock' => 2,
        ]);
        DB::table('cart_items')->insert([
            'user_id' => $customer->id, 'product_variant_id' => $this->variant, 'quantity' => 1,
        ]);
        $this->actingAs($customer);
    }

    public function test_invalid_phone_shows_field_error_without_creating_order_or_hold(): void
    {
        foreach (['cod', 'bank_transfer'] as $method) {
            foreach (['abc', '123', '0987abcdef', '+8498765432100', '0000000000', ''] as $phone) {
                $this->postJson('/checkout', $this->shipping($method, $phone))
                    ->assertUnprocessable()->assertJsonValidationErrors('recipient_phone');
            }
        }

        $this->followingRedirects()->from('/checkout')->post('/checkout', $this->shipping('bank_transfer', 'abc'))
            ->assertOk()
            ->assertSee('id="recipient-phone-error"', false)
            ->assertSee('aria-describedby="recipient-phone-error"', false)
            ->assertSee('Hãy nhập số điện thoại Việt Nam đúng định dạng')
            ->assertSee('value="abc"', false)
            ->assertSee('Hà Nội');

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('checkout_reservations', 0);
        $this->assertDatabaseHas('product_variants', ['id' => $this->variant, 'stock' => 2]);
        $this->assertDatabaseHas('cart_items', ['product_variant_id' => $this->variant, 'quantity' => 1]);
    }

    public function test_domestic_phone_can_place_cod_order(): void
    {
        $this->post('/checkout', $this->shipping('cod', '0987654321'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('orders', ['payment_method' => 'cod', 'recipient_phone' => '0987654321']);
        $this->assertDatabaseHas('product_variants', ['id' => $this->variant, 'stock' => 1]);
    }

    public function test_country_code_phone_can_create_qr_hold(): void
    {
        $this->post('/checkout', $this->shipping('bank_transfer', '+84987654321'))->assertSessionHasNoErrors();
        $this->assertDatabaseHas('checkout_reservations', ['recipient_phone' => '+84987654321']);
        $this->assertDatabaseCount('orders', 0);
    }

    private function shipping(string $method, string $phone): array
    {
        return [
            'recipient_name' => 'Khách thử',
            'recipient_phone' => $phone,
            'shipping_address' => 'Hà Nội',
            'payment_method' => $method,
        ];
    }
}
