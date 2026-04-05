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
        Schema::create('notification_type_translations', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('notification_type_id');
            $table->unsignedSmallInteger('language_id');
            $table->string('translation');
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('notification_type_id')
                ->references('id')
                ->on('notification_types')
                ->onDelete('cascade');

            $table->foreign('language_id')
                ->references('id')
                ->on('languages')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notification_type_translations');
    }
};
