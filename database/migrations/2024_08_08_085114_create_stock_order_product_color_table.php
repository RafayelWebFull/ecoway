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
        Schema::create('stock_order_product_colors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('stock_order_id');
            $table->unsignedBigInteger('stock_id');
            $table->unsignedInteger('count');
            $table->timestamps();
            $table->softDeletes();
            $table->foreign('stock_order_id')
                ->references('id')
                ->on('stock_orders')
                ->onDelete('cascade')
                ->onUpdate('cascade');
            $table->foreign('stock_id')
                ->references('id')
                ->on('stocks')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_order_product_color');
    }
};
