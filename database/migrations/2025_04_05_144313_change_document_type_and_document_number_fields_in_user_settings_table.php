<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE user_settings MODIFY document_type ENUM('passport', 'national_id')");

        Schema::table('user_settings', function (Blueprint $table) {
            $table->string('document_number')->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('ALTER TABLE user_settings MODIFY document_type VARCHAR(255)');

        Schema::table('user_settings', function (Blueprint $table) {
            $table->integer('document_number')->change();
        });
    }
};
