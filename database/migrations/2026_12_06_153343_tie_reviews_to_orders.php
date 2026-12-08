<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $hasOldIndex = Schema::hasIndex('reviews', 'reviews_user_product_unique');
        $hasDeletedAt = Schema::hasColumn('reviews', 'deleted_at');

        Schema::table('reviews', function (Blueprint $table) use ($hasOldIndex, $hasDeletedAt) {
            $table->foreignId('order_id')->nullable()->constrained('orders');
            $table->unique('order_id', 'reviews_order_unique');

            if ($hasOldIndex) {
                $table->dropUnique('reviews_user_product_unique');
            }

            if (! $hasDeletedAt) {
                $table->softDeletes();
            }
        });
    }

    public function down(): void
    {
        throw new \RuntimeException(
            'Không thể tự hoàn tác vì một khách có thể đã đánh giá cùng sản phẩm từ nhiều đơn.'
        );
    }
};