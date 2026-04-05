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
        Schema::table('user_product_color_availabilities', function (Blueprint $table) {
            $table->unsignedSmallInteger('gft_quantity')->after('quantity')->default(0);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('user_product_color_availabilities', function (Blueprint $table) {
            $table->dropColumn('gft_quantity');
        });
    }
};
