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
            $table->unsignedBigInteger('delivery_id')->nullable()->after('combined_order_id');
            $table->unsignedBigInteger('withdraw_request_id')->nullable()->after('delivery_id');

            $table->foreign('delivery_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade')
                ->onUpdate('cascade');
            $table->foreign('withdraw_request_id')
                ->references('id')
                ->on('delivery_withdraw_requests')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['orders_delivery_id_foreign', 'orders_withdraw_request_id_foreign']);
            $table->dropColumn(['delivery_id', 'withdraw_request_id']);
        });
    }
};
