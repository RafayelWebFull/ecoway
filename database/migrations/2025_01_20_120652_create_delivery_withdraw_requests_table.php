<?php

use App\Enums\WithdrawRequestReceiverEnum;
use App\Enums\WithdrawRequestStatusEnum;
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
        Schema::create('delivery_withdraw_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('delivery_id');
            $table->unsignedInteger('period_id');
            $table->string('comment')->nullable();
            $table->unsignedTinyInteger('status')->default(WithdrawRequestStatusEnum::NOT_PAID->value);
            $table->unsignedTinyInteger('receiver_type')->default(WithdrawRequestReceiverEnum::ADMIN->value);
            $table->boolean('is_read')->default(false);
            $table->timestamps();

            $table->foreign('delivery_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade')
                ->onUpdate('cascade');
            $table->foreign('period_id')
                ->references('id')
                ->on('periods')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_withdraw_requests');
    }
};
