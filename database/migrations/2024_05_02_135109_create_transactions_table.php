<?php

use App\Enums\TransactionTypeEnum;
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
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('user_id_from');
            $table->unsignedBigInteger('user_id_to')->nullable();
            $table->unsignedBigInteger('wallet_id_from');
            $table->unsignedBigInteger('wallet_id_to')->nullable();
            $table->decimal('amount', 16, 2);
            $table->unsignedTinyInteger('type')->default(TransactionTypeEnum::E_WALLET->value);
            $table->string('description')->nullable();

            $table->timestamps();

            $table->foreign('user_id_from')
                ->references('id')
                ->on('users')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            $table->foreign('user_id_to')
                ->references('id')
                ->on('users')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            $table->foreign('wallet_id_from')
                ->references('id')
                ->on('wallets')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            $table->foreign('wallet_id_to')
                ->references('id')
                ->on('wallets')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
