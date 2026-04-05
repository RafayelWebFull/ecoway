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
        Schema::create('contact_detail_translations', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('contact_detail_id');
            $table->unsignedSmallInteger('language_id');
            $table->string('name', 64)->unique();
            $table->softDeletes();
            $table->timestamps();
            $table->foreign('contact_detail_id')
                ->references('id')
                ->on('contact_details')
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
        Schema::dropIfExists('contact_detail_translations');
    }
};
