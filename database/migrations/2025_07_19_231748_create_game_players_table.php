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
        Schema::create('game_players', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('game_id');
            $table->uuid('user_id');
            $table->enum('player_color', ['red', 'blue', 'yellow', 'purple']);
            $table->integer('turn_order')->comment('1-4');
            $table->boolean('is_active')->default(true)->comment('Currently connected');
            $table->integer('staging_discs')->default(0)->comment('Discs in staging area');
            $table->integer('research')->default(0)->comment('Current research points');
            $table->integer('reputation')->default(0)->comment('Reputation track level');
            $table->integer('coordination')->default(0)->comment('Coordination track level');
            $table->integer('inspiration')->default(0)->comment('Inspiration track level');
            $table->integer('ingenuity')->default(0)->comment('Ingenuity track level');
            $table->integer('dive_token_id')->nullable()->comment('Current unused dive token');
            $table->timestamps();

            $table->foreign('game_id')->references('id')->on('games')->onDelete('cascade');
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->unique(['game_id', 'player_color']);
            $table->unique(['game_id', 'turn_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('game_players');
    }
};
