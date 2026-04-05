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
        Schema::table('contact_detail_translations', function (Blueprint $table) {
            $table->dropUnique(['name']);
            $table->string('name')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('contact_detail_translations', function (Blueprint $table) {
            $table->unique('name');
            $table->string('name', 64)->change();
        });
    }
};
