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
            $table->unsignedBigInteger('pay_delivery_fee_request_id')->nullable()->after('withdraw_request_id');

            $table->foreign('pay_delivery_fee_request_id')
                ->references('id')
                ->on('delivery_withdraw_requests')
                ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['pay_delivery_fee_request_id']);
            $table->dropColumn('pay_delivery_fee_request_id');
        });
    }
};
