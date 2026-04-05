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
        Schema::create('privacy_management_page_translations', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('privacy_management_page_id');
            $table->unsignedSmallInteger('language_id');
            $table->string('title', 64)->unique();
            $table->text('text');
            $table->timestamps();
            $table->foreign('privacy_management_page_id', 'pm_page_id_foreign')
                ->references('id')
                ->on('privacy_management_pages')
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
        Schema::dropIfExists('privacy_management_page_translations');
    }
};
