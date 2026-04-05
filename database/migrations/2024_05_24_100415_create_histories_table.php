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
        Schema::create('histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->unsignedBigInteger('retired_user_id')->nullable();
            $table->unsignedInteger('period_id');
            $table->unsignedSmallInteger('rank_id')->default(0);
            $table->unsignedBigInteger('wallet_id')->nullable();
            $table->decimal('amount', 16)->default(0);
            $table->decimal('point', 16)->default(0);
            $table->decimal('pgv', 16)->default(0);
            $table->decimal('tgv', 16)->default(0);
            $table->boolean('is_active')->default(false);
            $table->timestamps();

            $table->foreign('user_id')
                  ->references('id')
                  ->on('users')
                  ->onDelete('set null');

            $table->foreign('retired_user_id')
                  ->references('id')
                  ->on('retired_users')
                  ->onDelete('set null');

            $table->foreign('period_id')
                ->references('id')
                ->on('periods')
                ->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('histories');
    }
};
