<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class CartVariantUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_change_size_and_color_and_merge_identical_variants(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $product = $this->product('Áo khoác');
        $original = $this->variant($product, 'M', 'Trắng', 5);
        $target = $this->variant($product, 'L', 'Đen', 3);
        $item = $this->putInCart($customer, $original, 1);
        $url = route('cart.update', $item);

        $this->actingAs($customer)->get('/cart')->assertOk()
            ->assertSee('data-cart-size', false)->assertSee('data-cart-color', false)
            ->assertSee('Đen');
        $this->patch($url, ['variant_id' => $target, 'quantity' => 2])
            ->assertRedirect('/cart')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('cart_items', ['id' => $item, 'product_variant_id' => $target, 'quantity' => 2]);

        $source = $this->putInCart($customer, $original, 1);
        $this->patchJson(route('cart.update', $source), ['variant_id' => $target, 'quantity' => 2])
            ->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $this->assertDatabaseHas('cart_items', ['id' => $source, 'product_variant_id' => $original, 'quantity' => 1]);
        $this->assertDatabaseHas('cart_items', ['id' => $item, 'product_variant_id' => $target, 'quantity' => 2]);

        $this->patch(route('cart.update', $source), ['variant_id' => $target, 'quantity' => 1])
            ->assertRedirect('/cart')->assertSessionHasNoErrors();
        $this->assertDatabaseMissing('cart_items', ['id' => $source]);
        $this->assertDatabaseHas('cart_items', ['id' => $item, 'product_variant_id' => $target, 'quantity' => 3]);

        $this->patch($url, ['quantity' => 1])->assertRedirect('/cart')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('cart_items', ['id' => $item, 'product_variant_id' => $target, 'quantity' => 1]);
    }

    public function test_variant_updates_respect_product_ownership_and_qr_holds(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $holder = User::factory()->create(['role' => 'customer']);
        $product = $this->product('Áo khoác');
        $original = $this->variant($product, 'M', 'Trắng', 5);
        $target = $this->variant($product, 'L', 'Đen', 1);
        $unrelated = $this->variant($this->product('Quần'), 'M', 'Trắng', 5);
        $item = $this->putInCart($customer, $original, 1);
        $heldItem = $this->putInCart($holder, $target, 1);
        $url = route('cart.update', $item);

        $this->actingAs($holder)->post('/checkout', [
            'recipient_name' => 'Khách thử', 'recipient_phone' => '0900000000',
            'shipping_address' => 'Hà Nội', 'payment_method' => 'bank_transfer',
        ])->assertSessionHasNoErrors();
        $hold = DB::table('checkout_reservations')->value('id');
        $this->get('/cart')->assertOk()->assertDontSee('data-cart-variants', false);
        $this->patchJson(route('cart.update', $heldItem), ['variant_id' => $original, 'quantity' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors('cart');

        $this->actingAs($customer)
            ->patchJson(route('cart.update', $heldItem), ['variant_id' => $original, 'quantity' => 1])
            ->assertNotFound();
        $this->patchJson($url, ['variant_id' => $unrelated, 'quantity' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors('variant_id');
        $this->patchJson($url, ['variant_id' => $target, 'quantity' => 1])
            ->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $this->assertDatabaseHas('cart_items', ['id' => $item, 'product_variant_id' => $original, 'quantity' => 1]);

        $this->actingAs($holder)->delete(route('checkout.transfer.cancel', $hold))->assertRedirect('/checkout');
        $this->actingAs($customer)->patch($url, ['variant_id' => $target, 'quantity' => 1])
            ->assertRedirect('/cart')->assertSessionHasNoErrors();
        $this->assertDatabaseHas('cart_items', ['id' => $item, 'product_variant_id' => $target, 'quantity' => 1]);
    }

    private function product(string $name): int
    {
        return DB::table('products')->insertGetId([
            'category_id' => DB::table('categories')->insertGetId(['name' => $name]),
            'name' => $name,
            'price' => 200000,
        ]);
    }

    private function variant(int $product, string $size, string $color, int $stock): int
    {
        return DB::table('product_variants')->insertGetId(['product_id' => $product, ...compact('size', 'color', 'stock')]);
    }

    private function putInCart(User $user, int $variant, int $quantity): int
    {
        return DB::table('cart_items')->insertGetId(['user_id' => $user->id, 'product_variant_id' => $variant, 'quantity' => $quantity]);
    }
}
