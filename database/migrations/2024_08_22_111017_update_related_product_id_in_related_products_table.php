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
        Schema::table('related_products', function (Blueprint $table) {
            $table->dropForeign(['related_product_id']);
            $table->dropColumn('related_product_id');
            $table->unsignedBigInteger('related_product_color_id')->after('product_id');

            $table->foreign('related_product_color_id')
                ->references('id')
                ->on('product_colors')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('related_products', function (Blueprint $table) {
            $table->dropForeign(['related_product_color_id']);
            $table->dropColumn('related_product_color_id');
            $table->unsignedBigInteger('related_product_id');

            $table->foreign('related_product_id')
                ->references('id')
                ->on('products')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });
    }
};
