<?php

use Illuminate\Database\Migrations\Migration;
use MongoDB\Laravel\Schema\Blueprint as MongoBlueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The name of the connection to use.
     *
     * @var string
     */
    protected $connection = 'mongodb';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('user_period_histories', function (MongoBlueprint $table) {
            $table->integer('period_id');
            $table->integer('level');
            $table->smallInteger('rank_id');
            $table->integer('ssid');
            $table->integer('parent_ssid');
            $table->string('name');
            $table->string('email');
            $table->string('pos');
            $table->float('pv');
            $table->float('pgv');
            $table->float('tgv');
            $table->integer('follower_count');
            $table->integer('new_follower_count');
            $table->integer('active_follower_count');
            $table->tinyInteger('retired');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::connection($this->connection)->dropIfExists('user_histories');
    }
};
