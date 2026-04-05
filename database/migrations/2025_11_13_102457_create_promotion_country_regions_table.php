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
        Schema::create('promotion_country_regions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('promotion_id')->constrained('promotions')->cascadeOnDelete();
            $table->unsignedSmallInteger('country_id');
            $table->foreign('country_id')
                ->references('id')
                ->on('local_countries')
                ->cascadeOnDelete();
            $table->unsignedSmallInteger('region_id');
            $table->foreign('region_id')
                ->references('id')
                ->on('local_country_regions')
                ->cascadeOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('promotion_country_regions');
    }
};
