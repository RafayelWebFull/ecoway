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
//        Schema::table('currency_exchanges', function (Blueprint $table) {
//            $table->renameColumn('currency_id', 'site_currency_id');
//            $table->foreign('site_currency_id')
//                ->references('id')
//                ->on('site_currencies')
//                ->onDelete('cascade');
//        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
//        Schema::table('currency_exchanges', function (Blueprint $table) {
//            $table->renameColumn('site_currency_id', 'currency_id');
//            $table->foreign('currency_id')
//                ->references('id')
//                ->on('currencies')
//                ->onDelete('cascade');
//        });
    }
};
