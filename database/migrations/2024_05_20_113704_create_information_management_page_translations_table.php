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
        Schema::create('inf_management_page_translations', function (Blueprint $table) {
            $table->unsignedInteger('id', true);
            $table->unsignedSmallInteger('inf_management_id');
            $table->unsignedSmallInteger('language_id');
            $table->string('title', 64);
            $table->string('link', 128)->nullable();
            $table->text('text')->nullable();
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('inf_management_id')
                ->references('id')
                ->on('information_management_pages')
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
        Schema::dropIfExists('inf_management_page_translations');
    }
};
