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
        Schema::create('impact_markers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('game_player_id');
            $table->integer('hex_q')->comment('Hexagonal Q coordinate');
            $table->integer('hex_r')->comment('Hexagonal R coordinate');
            $table->integer('hex_s')->comment('Hexagonal S coordinate');
            $table->integer('points_earned')->comment('Points from this marker');
            $table->timestamps();

            $table->foreign('game_player_id')->references('id')->on('game_players')->onDelete('cascade');
            $table->unique(['game_player_id', 'hex_q', 'hex_r', 'hex_s']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('impact_markers');
    }
};
