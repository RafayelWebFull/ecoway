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
        Schema::create('request_reject_fields', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('update_profile_request_id');
            $table->string('field', 64);
            $table->softDeletes();
            $table->timestamps();

            $table->foreign('update_profile_request_id')
                ->references('id')
                ->on('update_profile_requests')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('update_profile_request_reject_inputs');
    }
};
