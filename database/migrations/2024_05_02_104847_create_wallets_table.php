<?php

use App\Enums\WalletTypeEnum;
use App\Enums\WalletTypeNameEnum;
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
        Schema::create('wallets', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('site_currency_id');
            $table->string('name', 32)->default(WalletTypeNameEnum::GENERAL->value);
            $table->unsignedTinyInteger('type')->default(WalletTypeEnum::GENERAL->value);
            $table->decimal('amount', 16, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->foreign('user_id')->references('id')->on('users')
                ->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('site_currency_id')->references('id')->on('site_currencies')
                ->onDelete('cascade')->onUpdate('cascade');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('wallets');
    }
};
