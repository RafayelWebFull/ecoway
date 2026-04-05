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
        Schema::create('landing_section_translations', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('landing_section_id');
            $table->unsignedSmallInteger('language_id');
            $table->string('title');
            $table->timestamps();
            $table->foreign('landing_section_id')
                ->references('id')
                ->on('landing_sections')
                ->onDelete('cascade')
                ->onUpdate('cascade');
            $table->foreign('language_id')
                ->references('id')
                ->on('languages')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('landing_section_translations');
    }
};
