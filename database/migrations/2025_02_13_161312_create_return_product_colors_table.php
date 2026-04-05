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
        Schema::create('return_product_colors', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('return_product_order_id');
            $table->unsignedBigInteger('stock_id');
            $table->integer('quantity');
            $table->timestamps();

            $table->foreign('return_product_order_id')
                ->references('id')
                ->on('return_product_orders')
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
        Schema::dropIfExists('return_product_colors');
    }
};
