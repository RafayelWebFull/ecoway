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
        Schema::table('combined_orders', function (Blueprint $table) {
            $table->unsignedBigInteger('main_order_id')->nullable()->after('id');

            $table->foreign('main_order_id')
                ->references('id')
                ->on('orders')
                ->onUpdate('cascade')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('combined_orders', function (Blueprint $table) {
            $table->dropForeign('combined_orders_main_order_id_foreign');
            $table->dropColumn('main_order_id');
        });
    }
};
