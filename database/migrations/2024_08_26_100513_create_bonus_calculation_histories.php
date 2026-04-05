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
        Schema::create('bonus_calculation_histories', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('period_id');
            $table->unsignedTinyInteger('status')->default(0);
            $table->timestamps();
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
        Schema::dropIfExists('bonus_calculation_histories');
    }
};
