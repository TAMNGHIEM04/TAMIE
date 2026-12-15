<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table) {
            $table->decimal('average_unit_cost', 14, 4)->nullable();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->decimal('unit_cost', 14, 4)->nullable();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedBigInteger('transfer_received_amount')->nullable();
            $table->timestamp('transfer_checked_at')->nullable();
            $table->timestamp('refunded_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['transfer_received_amount', 'transfer_checked_at', 'refunded_at']);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('unit_cost');
        });

        Schema::table('product_variants', function (Blueprint $table) {
            $table->dropColumn('average_unit_cost');
        });
    }
};
