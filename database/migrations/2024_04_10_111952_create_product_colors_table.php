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
        Schema::create('product_colors', function (Blueprint $table) {
            $table->id();
            $table->string('color_code', 8);
            $table->unsignedInteger('available_quantity');
            $table->unsignedInteger('available_gft');
            $table->unsignedBigInteger('product_id');
            $table->unsignedInteger('created_by');
            $table->unsignedInteger('updated_by')->nullable();
            $table->boolean('is_available')->default(true);
            $table->boolean('is_priority_color')->default(true);
            $table->boolean('is_new')->default(true);
            $table->boolean('is_new_color')->default(false);
            $table->boolean('is_restocked')->default(false);
            $table->boolean('is_bestseller')->default(false);
            $table->foreign('product_id')->references('id')->on('products')
                ->onDelete('cascade')->onUpdate('cascade');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_colors');
    }
};
