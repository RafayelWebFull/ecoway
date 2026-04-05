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
        Schema::table('user_settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('local_country_id')->nullable()->change();
            $table->unsignedSmallInteger('local_country_region_id')->nullable()->change();
            $table->enum('document_type', ['passport', 'national_id'])->nullable()->change();
            $table->integer('document_number')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('local_country_id');
            $table->unsignedSmallInteger('local_country_region_id');
            $table->enum('document_type', ['passport', 'national_id']);
            $table->integer('document_number');
        });
    }
};
