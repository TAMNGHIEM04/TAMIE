<?php

namespace Tests\Feature;

use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class VariantEditProtectionTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $customer;
    private int $product;
    private int $variant;
    private string $index;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => 'admin']);
        $this->customer = User::factory()->create(['role' => 'customer']);
        $category = DB::table('categories')->insertGetId(['name' => 'Áo']);
        $this->product = DB::table('products')->insertGetId([
            'category_id' => $category, 'name' => 'Áo khoác', 'price' => 200000, 'purchase_price' => 120000,
        ]);
        $this->variant = DB::table('product_variants')->insertGetId([
            'product_id' => $this->product, 'size' => '2XL', 'color' => 'Be', 'stock' => 1,
        ]);
        $this->index = "/admin/products/{$this->product}/variants";
    }

    private function checkout(string $method): void
    {
        $this->actingAs($this->customer)->post("/products/{$this->product}/cart", [
            'variant_id' => $this->variant, 'quantity' => 1,
        ])->assertSessionHasNoErrors();

        $this->post('/checkout', [
            'recipient_name' => 'Khách thử', 'recipient_phone' => '0900000000',
            'shipping_address' => 'Hà Nội', 'payment_method' => $method,
        ])->assertSessionHasNoErrors();
    }

    private function assertEditable(int $stock): void
    {
        $this->actingAs($this->admin)->patch("$this->index/$this->variant", [
            'size' => 'S', 'color' => 'Đen',
        ])->assertRedirect($this->index)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('product_variants', [
            'id' => $this->variant, 'size' => 'S', 'color' => 'Đen', 'stock' => $stock,
        ]);
    }

    public function test_qr_hold_blocks_stale_edit_and_preserves_variant_through_order_and_cancellation(): void
    {
        $other = DB::table('product_variants')->insertGetId([
            'product_id' => $this->product, 'size' => 'M', 'color' => 'Be', 'stock' => 2,
        ]);
        $this->actingAs($this->admin)->get($this->index)->assertOk()->assertViewHas('editLocks', []);
        $this->checkout('bank_transfer');
        $hold = DB::table('checkout_reservations')->sole();

        $this->actingAs($this->admin)->from($this->index)->patch("$this->index/$this->variant", [
            'form_id' => "variant-$this->variant", 'size' => 'S', 'color' => 'Đen',
        ])->assertRedirect($this->index)->assertSessionHasErrors('variant');

        $page = $this->get($this->index)->assertOk()->assertSee('đang được giữ để thanh toán QR');
        $doc = new DOMDocument;
        $doc->loadHTML($page->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($doc);
        $form = "variant-$this->variant";
        $this->assertSame(2, $xpath->query("//input[@form='$form' and @disabled]")->length);
        $this->assertSame('2XL', $xpath->evaluate("string(//input[@id='$form-size']/@value)"));
        $this->assertSame('Be', $xpath->evaluate("string(//input[@id='$form-color']/@value)"));
        $this->assertSame(1, $xpath->query("//form[@id='$form']/button[@disabled]")->length);
        $this->assertSame(2, $xpath->query("//input[@form='variant-$other' and not(@disabled)]")->length);
        $this->patch("$this->index/$other", ['size' => 'L', 'color' => 'Be'])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('product_variants', ['id' => $other, 'size' => 'L']);

        $this->actingAs($this->customer)->post("/checkout/transfer/$hold->id")->assertSessionHasNoErrors();
        $order = DB::table('orders')->sole();
        $this->assertDatabaseHas('order_items', [
            'order_id' => $order->id, 'product_variant_id' => $this->variant, 'size' => '2XL', 'color' => 'Be',
        ]);
        $this->assertDatabaseHas('product_variants', [
            'id' => $this->variant, 'size' => '2XL', 'color' => 'Be', 'stock' => 0,
        ]);
        $this->actingAs($this->admin)->patchJson("$this->index/$this->variant", [
            'size' => '2XL', 'color' => 'Đen',
        ])->assertUnprocessable()->assertJsonValidationErrors('variant');
        $this->actingAs($this->customer)->patch("/orders/$order->id/cancel")->assertSessionHasNoErrors();
        $this->assertEditable(1);
        $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'size' => '2XL', 'color' => 'Be']);
    }

    public function test_cod_order_prevents_size_or_color_changes_until_completion(): void
    {
        $this->checkout('cod');
        $order = DB::table('orders')->sole();
        $this->actingAs($this->admin);

        foreach (['pending', 'confirmed', 'shipping'] as $status) {
            $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => $status]);
            $this->get($this->index)->assertOk()->assertSee('thuộc đơn hàng chưa hoàn tất');
            foreach ([['size' => 'M', 'color' => 'Be'], ['size' => '2XL', 'color' => 'Đen']] as $change) {
                $this->patchJson("$this->index/$this->variant", $change)
                    ->assertUnprocessable()->assertJsonValidationErrors('variant');
            }
            $this->patch("/admin/orders/$order->id/advance/$status")->assertSessionHasNoErrors();
        }

        $this->assertDatabaseHas('orders', ['id' => $order->id, 'status' => 'completed']);
        $this->assertEditable(0);
    }

    public function test_cancelling_qr_hold_releases_edit_lock(): void
    {
        $this->checkout('bank_transfer');
        $hold = DB::table('checkout_reservations')->sole();
        $this->delete("/checkout/transfer/$hold->id")->assertRedirect('/checkout');
        $this->assertEditable(1);
    }

    public function test_expired_qr_hold_does_not_block_changes(): void
    {
        $this->checkout('bank_transfer');
        $this->travel(15)->minutes();
        $this->assertEditable(1);
    }
}
