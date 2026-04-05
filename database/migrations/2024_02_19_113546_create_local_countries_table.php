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
        Schema::create('local_countries', function (Blueprint $table) {
            $table->unsignedSmallInteger('id', true);
            $table->string('name', 128);
            $table->string('code', 3)->unique();
            $table->string('lang_name', '64')->nullable();
            $table->string('lang_code', 5)->nullable();
            $table->string('flag', 128)->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('local_countries');
    }
};
