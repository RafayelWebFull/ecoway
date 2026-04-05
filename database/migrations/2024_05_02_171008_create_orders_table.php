<?php

use App\Enums\OrderStatusEnum;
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
        Schema::create('orders', function (Blueprint $table) {
            $table->id()->startingValue(1000000);
            $table->unsignedBigInteger('user_id');
            $table->unsignedInteger('order_amount');
            $table->unsignedInteger('shipping_amount');
            $table->unsignedInteger('order_owing_amount');
            $table->unsignedInteger('shipping_owing_amount');
            $table->unsignedTinyInteger('status')->default(OrderStatusEnum::CONFIRMED);
            $table->unsignedTinyInteger('order_payment_method');
            $table->unsignedTinyInteger('shipping_payment_method');
            $table->unsignedInteger('point');
            $table->unsignedTinyInteger('recipient');
            $table->boolean('notify_me')->default(false);
            $table->boolean('is_calculated')->default(false);
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
