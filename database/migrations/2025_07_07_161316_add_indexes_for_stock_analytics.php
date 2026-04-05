<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        // Add indexes to order_product_color_logs
        Schema::table('order_product_color_logs', function (Blueprint $table) {
            $table->index(['deleted_at', 'order_id', 'product_color_id'], 'idx_opcl_deleted_order_product');
        });

        // Add indexes to orders
        Schema::table('orders', function (Blueprint $table) {
            $table->index(['deleted_at', 'created_at', 'warehouse_id', 'id', 'order_payment_currency_type'], 'idx_orders_main');
        });

        // Add indexes to product_colors
        Schema::table('product_colors', function (Blueprint $table) {
            $table->index(['id', 'product_id', 'code'], 'idx_pc_main');
        });

        // Add indexes to products
        Schema::table('products', function (Blueprint $table) {
            $table->index(['id', 'brand_id'], 'idx_products_main');
        });

        // Add indexes to brand_translations
        Schema::table('brand_translations', function (Blueprint $table) {
            $table->index(['brand_id', 'language_id', 'deleted_at'], 'idx_bt_brand_lang_deleted');
        });

        // Add indexes to product_color_translations
        Schema::table('product_color_translations', function (Blueprint $table) {
            $table->index(['product_color_id', 'language_id', 'deleted_at'], 'idx_pct_color_lang_deleted');
        });
    }

    public function down(): void
    {
        Schema::table('order_product_color_logs', function (Blueprint $table) {
            $table->dropIndex('idx_opcl_deleted_order_product');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex('idx_orders_main');
        });

        Schema::table('product_colors', function (Blueprint $table) {
            $table->dropIndex('idx_pc_main');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex('idx_products_main');
        });

        Schema::table('brand_translations', function (Blueprint $table) {
            $table->dropIndex('idx_bt_brand_lang_deleted');
        });

        Schema::table('product_color_translations', function (Blueprint $table) {
            $table->dropIndex('idx_pct_color_lang_deleted');
        });
    }
};
