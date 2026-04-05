<?php

use App\Enums\DocumentTypeEnum;
use App\Enums\UpdateProfileStatusEnum;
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
        Schema::create('update_profile_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('name', 256)->nullable();
            $table->string('phone_number');
            $table->string('email');
            $table->string('profile_image', 64)->nullable();
            $table->string('document_image', 64)->nullable();
            $table->date('birthdate');
            $table->unsignedSmallInteger('local_country_id');
            $table->unsignedSmallInteger('local_country_region_id');
            $table->unsignedSmallInteger('nationality_id');
            $table->enum('document_type', array_column(DocumentTypeEnum::cases(), 'value'));
            $table->integer('document_number');
            $table->string('address');
            $table->string('address2')->nullable();
            $table->enum('status', array_column(UpdateProfileStatusEnum::cases(), 'value'));
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('local_country_region_id')
                ->references('id')
                ->on('local_country_regions')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            $table->foreign('local_country_id')
                ->references('id')
                ->on('local_countries')
                ->onDelete('cascade')
                ->onUpdate('cascade');

            $table->foreign('nationality_id')
                ->references('id')
                ->on('nationalities')
                ->onDelete('cascade')
                ->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('update_profile_requests');
    }
};
