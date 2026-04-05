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
        Schema::create('user_shipping_addresses', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->unique();
            $table->unsignedSmallInteger('local_country_id');
            $table->unsignedSmallInteger('local_country_region_id');
            $table->string('name', 255);
            $table->string('phone_number', 64);
            $table->string('phone_number2', 64)->nullable();
            $table->string('street_name', 64);
            $table->string('apartment', 64);
            $table->string('floor', 64)->nullable();
            $table->text('description')->nullable();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            $table->foreign('local_country_id')
                ->references('id')
                ->on('local_countries')
                ->onDelete('cascade');

            $table->foreign('local_country_region_id')
                ->references('id')
                ->on('local_country_regions')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('user_shipping_addresses');
    }
};
