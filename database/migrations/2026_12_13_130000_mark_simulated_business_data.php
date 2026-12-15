<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_receipts', function (Blueprint $table) {
            $table->boolean('is_demo')->default(false);
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->boolean('is_demo_cost')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('is_demo_cost');
        });

        Schema::table('stock_receipts', function (Blueprint $table) {
            $table->dropColumn('is_demo');
        });
    }
};
