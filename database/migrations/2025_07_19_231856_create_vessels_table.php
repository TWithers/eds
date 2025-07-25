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
        Schema::create('vessels', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('game_player_id');
            $table->uuid('ocean_board_id');
            $table->integer('vessel_index')->comment('Which vessel (1-3) for the player');
            $table->timestamps();

            $table->foreign('game_player_id')->references('id')->on('game_players')->onDelete('cascade');
            $table->foreign('ocean_board_id')->references('id')->on('ocean_boards')->onDelete('cascade');
            $table->unique(['game_player_id', 'vessel_index']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vessels');
    }
};
