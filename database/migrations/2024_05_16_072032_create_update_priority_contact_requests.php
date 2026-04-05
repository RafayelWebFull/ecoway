<?php

use App\Enums\PriorityUserContactStatusEnum;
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
        Schema::create('update_priority_contact_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedTinyInteger('type');
            $table->unsignedTinyInteger('sub_type')->nullable();
            $table->string('nick_name', 255)->nullable();
            $table->string('contact', 255);
            $table->enum('status', array_column(PriorityUserContactStatusEnum::cases(), 'value'));
            $table->timestamps();
            $table->softDeletes();

            $table->foreign('user_id')
                ->references('id')
                ->on('users')
                ->onUpdate('cascade')
                ->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('update_priority_contact_requests');
    }
};
