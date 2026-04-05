<?php

use App\Enums\InformationManagementPageType;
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
        Schema::create('information_management_pages', function (Blueprint $table) {
            $table->unsignedSmallInteger('id', true);
            $table->string('slug', 128)->unique();
            $table->enum('type', array_column(InformationManagementPageType::cases(), 'value'));
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('information_management_pages');
    }
};
