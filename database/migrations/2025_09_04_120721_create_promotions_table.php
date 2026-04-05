<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('promotions', function (Blueprint $table) {
            $table->id();

            $table->unsignedInteger('period_id')->nullable();
            $table->foreign('period_id')->references('id')->on('periods')->nullOnDelete();

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();

            $table->integer('from_pv');
            $table->integer('to_pv');
            $table->unsignedTinyInteger('trigger_type')->comment('App\Enums\PromotionTriggerTypeEnum');

            $table->json('access_to_promotion')->nullable();

            $table->integer('priority')->default(0);
            $table->boolean('is_active')->default(false);
            $table->timestamp('start_date')->nullable();
            $table->timestamp('end_date')->nullable();
            $table->unsignedTinyInteger('type')->comment('App\Enums\PromotionTypeEnum');
            $table->unsignedTinyInteger('branch_scope')->nullable()->comment('App\Enums\PromotionOwnerTypeEnum');

            $table->timestamps();
        });
    }

    public function down(): void {
        Schema::dropIfExists('promotions');
    }
};
