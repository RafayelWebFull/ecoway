<?php

use App\Enums\DeliveryRequestAcceptedStatusEnum;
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
        Schema::table('delivery_withdraw_requests', function (Blueprint $table) {
            $table->unsignedInteger('accepted_status')
                ->default(DeliveryRequestAcceptedStatusEnum::PENDING->value)->after('status');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('delivery_withdraw_requests', function (Blueprint $table) {
            $table->dropColumn('accepted_status');
        });
    }
};
