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
        Schema::table('user_settings', function (Blueprint $table) {
            $table->boolean('is_blocked_for_top_pgv')->default(false)->after('is_closed_for_bonus_calculation');
            $table->boolean('is_blocked_for_top_mentor')->default(false)->after('is_blocked_for_top_pgv');
            $table->boolean('is_blocked_for_top_recruiter')->default(false)->after('is_blocked_for_top_mentor');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_settings', function (Blueprint $table) {
            $table->dropColumn(['is_blocked_for_top_pgv', 'is_blocked_for_top_mentor', 'is_blocked_for_top_recruiter']);
        });
    }
};
