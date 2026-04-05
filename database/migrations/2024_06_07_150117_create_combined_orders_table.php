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
        Schema::create('combined_orders', function (Blueprint $table) {
            $table->id()->startingValue(1000000);
            $table->unsignedBigInteger('user_id');
            $table->unsignedSmallInteger('local_country_id');
            $table->unsignedSmallInteger('local_country_region_id');
            $table->decimal('shipping_amount', 16, 2);
            $table->string('phone_number', 64);
            $table->string('address', 256);
            $table->unsignedTinyInteger('status');
            $table->text('info')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            $table->foreign('local_country_id')
                ->references('id')
                ->on('local_countries')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            $table->foreign('local_country_region_id')
                ->references('id')
                ->on('local_country_regions')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('combined_orders');
    }
};
