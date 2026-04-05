<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('promotion_products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promotion_id')->constrained('promotions')->cascadeOnDelete();
            $table->foreignId('product_colors_id')->constrained('product_colors')->cascadeOnDelete();
            $table->decimal('discounted_price', 16, 2)->nullable();
            $table->decimal('discounted_point', 16, 2)->nullable();
            $table->decimal('discount_percent', 5)->nullable();

            $table->timestamps();

            $table->unique(['promotion_id', 'product_colors_id']);
        });
    }

    public function down(): void {
        Schema::dropIfExists('promotion_products');
    }
};
