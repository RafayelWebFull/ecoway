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
        Schema::table('marketing_inf_page_translations', function (Blueprint $table) {
            $table->text('link')->nullable()->change();
            $table->text('title')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('marketing_inf_page_translations', function (Blueprint $table) {
            $table->string('link')->nullable()->change();
            $table->string('title')->change();
        });
    }
};
