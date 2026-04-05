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
        Schema::create('product_translations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('product_id');
            $table->unsignedSmallInteger('language_id');
            $table->string('name', 64);
            $table->string('section_title_1', 64)->nullable();
            $table->text('section_description_1')->nullable();
            $table->string('section_title_2', 64)->nullable();
            $table->text('section_description_2')->nullable();
            $table->string('section_title_3', 64)->nullable();
            $table->text('section_description_3')->nullable();
            $table->string('section_title_4', 64)->nullable();
            $table->text('section_description_4')->nullable();
            $table->foreign('product_id')->references('id')->on('products')
                ->onDelete('cascade')->onUpdate('cascade');
            $table->foreign('language_id')->references('id')->on('languages')
                ->onDelete('cascade')->onUpdate('cascade');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('product_translations');
    }
};
