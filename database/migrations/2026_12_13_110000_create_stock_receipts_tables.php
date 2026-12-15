<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_receipts', function (Blueprint $table) {
            $table->id();
            $table->uuid('confirmation_id')->unique();
            $table->foreignId('product_id')->constrained();
            $table->foreignId('user_id')->constrained();
            $table->string('product_name');
            $table->unsignedBigInteger('total_quantity');
            $table->unsignedBigInteger('total_amount');
            $table->timestamp('received_at')->index();
        });

        Schema::create('stock_receipt_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_receipt_id')->constrained();
            $table->foreignId('product_variant_id')->constrained();
            $table->string('size', 20);
            $table->string('color', 50);
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('stock_before');
            $table->unsignedInteger('unit_price');
            $table->unique(['stock_receipt_id', 'product_variant_id'], 'stock_receipt_variant_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_receipt_items');
        Schema::dropIfExists('stock_receipts');
    }
};
