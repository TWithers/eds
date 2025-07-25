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
        Schema::create('games', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->integer('mission')->comment('Mission number (1-10)');
            $table->enum('mode', ['co-op', 'competitive'])->default('co-op');
            $table->integer('current_players')->comment('Current player count');
            $table->enum('status', ['setup', 'playing', 'completed', 'abandoned'])->default('setup');
            $table->integer('current_round')->comment('1-6 (1-7 for solo)');
            $table->enum('current_phase', ['preparation', 'staging'])->default('preparation');
            $table->uuid('current_player_id')->nullable()->comment('Who has the wave marker');
            $table->json('game_state')->comment('Current phase state and context');
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'current_round']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('games');
    }
};
