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
        Schema::create('academy_sub_pages', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('academy_page_id');
            $table->text('link')->nullable();
            $table->timestamps();

            $table->foreign('academy_page_id')
                ->references('id')
                ->on('academy_pages')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('academy_sub_pages');
    }
};
