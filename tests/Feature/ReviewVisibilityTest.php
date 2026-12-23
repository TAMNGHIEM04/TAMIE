<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ReviewVisibilityTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_hide_and_show_review_without_losing_media_or_restoring_review_slot(): void
    {
        Storage::fake('public');
        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create(['role' => 'customer']);
        $category = DB::table('categories')->insertGetId(['name' => 'Áo']);
        $product = DB::table('products')->insertGetId([
            'category_id' => $category, 'name' => 'Áo khoác', 'price' => 180000,
        ]);
        $variant = DB::table('product_variants')->insertGetId([
            'product_id' => $product, 'size' => 'M', 'color' => 'Be', 'stock' => 2,
        ]);
        $order = DB::table('orders')->insertGetId([
            'user_id' => $customer->id, 'recipient_name' => 'Khách thử',
            'recipient_phone' => '0987654321', 'shipping_address' => 'Hà Nội',
            'payment_method' => 'cod', 'status' => 'completed', 'total_amount' => 180000,
        ]);
        DB::table('order_items')->insert([
            'order_id' => $order, 'product_variant_id' => $variant, 'product_name' => 'Áo khoác',
            'size' => 'M', 'color' => 'Be', 'unit_price' => 180000, 'quantity' => 1,
        ]);
        $comment = 'Áo vừa người và vải dày.';
        $review = DB::table('reviews')->insertGetId([
            'user_id' => $customer->id, 'product_id' => $product, 'order_id' => $order, 'comment' => $comment,
        ]);
        $photo = 'reviews/mau-ao.jpg';
        $video = 'reviews/mau-ao.mp4';
        foreach (['photo' => $photo, 'video' => $video] as $kind => $path) {
            Storage::disk('public')->put($path, 'test media');
            DB::table('review_media')->insert(['review_id' => $review, 'kind' => $kind, 'path' => $path]);
        }

        $publicPage = route('products.show', $product);
        $visibility = route('admin.reviews.visibility', $review);
        $adminPage = route('admin.reviews.index');
        $this->get($publicPage)->assertOk()->assertSee($comment)->assertSee($photo)->assertSee($video);
        $this->actingAs($customer)->patch($visibility, ['visibility' => 'hidden'])->assertForbidden();

        $this->actingAs($admin)->get($adminPage)->assertSee('Ẩn đánh giá')->assertSee('Đang hiển thị');
        $this->patch($visibility, ['visibility' => 'hidden'])->assertRedirect($adminPage);
        $hiddenAt = DB::table('reviews')->where('id', $review)->value('hidden_at');
        $this->assertNotNull($hiddenAt);
        $this->assertDatabaseHas('reviews', ['id' => $review, 'deleted_at' => null]);
        $this->assertDatabaseCount('review_media', 2);
        Storage::disk('public')->assertExists([$photo, $video]);
        $this->get($adminPage)->assertSee($comment)->assertSee('Đã ẩn')->assertSee('Hiện lại');
        $this->get($publicPage)->assertDontSee($comment)->assertDontSee($photo)->assertDontSee($video);

        $this->actingAs($customer)->get(route('orders.show', $order))
            ->assertSee('Đã đánh giá tất cả sản phẩm trong đơn hàng này.');
        $this->postJson(route('orders.review.store', $order), ['product_id' => $product, 'comment' => 'Gửi lại'])
            ->assertUnprocessable()->assertJsonValidationErrors('product_id');
        $this->assertDatabaseCount('reviews', 1);

        $this->actingAs($admin)->patch($visibility, ['visibility' => 'visible'])->assertRedirect($adminPage);
        $this->assertDatabaseHas('reviews', ['id' => $review, 'hidden_at' => null, 'deleted_at' => null]);
        $this->get($publicPage)->assertSee($comment)->assertSee($photo)->assertSee($video);
        $this->delete('/admin/reviews/'.$review)->assertNotFound();
    }
}
