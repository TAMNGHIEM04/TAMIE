<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CartReservationWarningTest extends TestCase
{
    use RefreshDatabase;

    public function test_last_item_warning_is_only_shown_to_the_other_customer_during_a_qr_hold(): void
    {
        $holder = User::factory()->create(['role' => 'customer']);
        $other = User::factory()->create(['role' => 'customer']);
        $category = DB::table('categories')->insertGetId(['name' => 'Áo']);
        $product = DB::table('products')->insertGetId([
            'category_id' => $category, 'name' => 'Áo khoác', 'price' => 200000,
        ]);
        $variant = DB::table('product_variants')->insertGetId([
            'product_id' => $product, 'size' => '2XL', 'color' => 'Be', 'stock' => 1,
        ]);

        foreach ([$holder, $other] as $customer) {
            $this->actingAs($customer)->post("/products/$product/cart", [
                'variant_id' => $variant, 'quantity' => 1,
            ])->assertRedirect('/cart')->assertSessionHasNoErrors();
        }

        $warning = 'Số lượng trong giỏ vượt tồn khả dụng';
        $shipping = [
            'recipient_name' => 'Khách thử', 'recipient_phone' => '0900000000',
            'shipping_address' => 'Hà Nội', 'payment_method' => 'bank_transfer',
        ];

        foreach (['cancel', 'expire'] as $release) {
            $this->actingAs($holder)->post('/checkout', $shipping)->assertSessionHasNoErrors();
            $hold = DB::table('checkout_reservations')->max('id');
            $transferUrl = route('checkout.transfer.show', $hold);
            $this->get('/cart')->assertOk()->assertSee('Tiếp tục thanh toán')
                ->assertSee('Hủy giữ hàng')->assertSee($transferUrl)->assertDontSee($warning);
            $this->actingAs($other)->get('/cart')->assertOk()
                ->assertSee($warning)->assertSee('Hiện còn 0 chiếc.')->assertDontSee('Tiếp tục thanh toán');
            $this->postJson('/checkout', [...$shipping, 'payment_method' => 'cod'])
                ->assertUnprocessable()->assertJsonValidationErrors('cart');

            if ($release === 'cancel') {
                $this->actingAs($holder)->delete($transferUrl)->assertRedirect('/checkout');
            } else {
                $this->travel(16)->minutes();
            }

            $this->actingAs($other)->get('/cart')->assertOk()->assertDontSee($warning)->assertSee('Cập nhật');
            foreach ([$holder, $other] as $customer) {
                $this->assertDatabaseHas('cart_items', [
                    'user_id' => $customer->id, 'product_variant_id' => $variant, 'quantity' => 1,
                ]);
            }
        }
        $this->assertDatabaseCount('orders', 0);
    }
}
