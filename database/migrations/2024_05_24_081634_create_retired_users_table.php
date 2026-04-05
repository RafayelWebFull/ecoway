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

        Schema::create('retired_users', function (Blueprint $table) {
            $table->id();
            $table->integer('ssid')->unique();
            $table->integer('parent_ssid')->nullable();
            $table->string('name', '256')->nullable();
            $table->string('phone_number')->unique();
            $table->string('email')->unique();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('retired_users');
    }
};
