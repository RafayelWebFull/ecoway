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
        Schema::table('update_profile_requests', function (Blueprint $table) {
            $table->dropColumn(['profile_image', 'document_image']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('update_profile_requests', function (Blueprint $table) {
            $table->string('profile_image', 64)->nullable();
            $table->string('document_image', 64)->nullable();
        });
    }
};
