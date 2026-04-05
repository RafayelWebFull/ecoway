<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->decimal('order_amount', 16, 2)->change();
            $table->decimal('shipping_amount', 16, 2)->change();
            $table->decimal('order_owing_amount', 16, 2)->change();
            $table->decimal('shipping_owing_amount', 16, 2)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->unsignedInteger('order_amount');
            $table->unsignedInteger('shipping_amount');
            $table->unsignedInteger('order_owing_amount');
            $table->unsignedInteger('shipping_owing_amount');
        });
    }
};
