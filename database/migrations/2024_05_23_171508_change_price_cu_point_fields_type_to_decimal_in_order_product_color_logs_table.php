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
        Schema::table('order_product_color_logs', function (Blueprint $table) {
            $table->decimal('price_cu', 16, 2)->change();
            $table->decimal('point', 16, 2)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_product_color_logs', function (Blueprint $table) {
            $table->unsignedInteger('price_cu');
            $table->unsignedInteger('point');
        });
    }
};
