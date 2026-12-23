<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory_lots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_variant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('stock_receipt_item_id')->nullable()->unique()->constrained();
            $table->string('source', 20);
            $table->unsignedInteger('remaining_quantity');
            $table->decimal('unit_cost', 14, 4)->nullable();
            $table->boolean('is_demo_cost')->default(false);
            $table->index(['product_variant_id', 'id']);
        });

        Schema::create('order_item_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inventory_lot_id')->constrained();
            $table->unsignedInteger('quantity');
            $table->decimal('unit_cost', 14, 4)->nullable();
            $table->unique(['order_item_id', 'inventory_lot_id'], 'order_item_lot_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_item_allocations');
        Schema::dropIfExists('inventory_lots');
    }
};
