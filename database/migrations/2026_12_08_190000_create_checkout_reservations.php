<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('checkout_reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->unique()->constrained();
            $table->string('recipient_name');
            $table->string('recipient_phone', 25);
            $table->text('shipping_address');
            $table->unsignedBigInteger('total_amount');
            $table->timestamp('expires_at');
            $table->index(['user_id', 'expires_at']);
        });

        Schema::create('checkout_reservation_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('checkout_reservation_id')
                ->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')
                ->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('cart_item_id');
            $table->string('product_name');
            $table->string('size');
            $table->string('color');
            $table->unsignedBigInteger('unit_price');
            $table->unsignedInteger('quantity');
            $table->timestamp('expires_at');
            $table->index(['product_variant_id', 'expires_at'], 'reservation_items_variant_expiry');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checkout_reservation_items');
        Schema::dropIfExists('checkout_reservations');
    }
};
