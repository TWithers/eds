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
        Schema::create('activation_discs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('game_player_id');
            $table->uuid('ocean_board_id')->nullable();
            $table->uuid('journal_id')->nullable();
            $table->string('action_type')->comment('sonar, dive, conserve, etc.');
            $table->integer('action_index')->comment('Which action on the board/journal');
            $table->timestamps();

            $table->foreign('game_player_id')->references('id')->on('game_players')->onDelete('cascade');
            $table->foreign('ocean_board_id')->references('id')->on('ocean_boards')->onDelete('cascade');
            $table->foreign('journal_id')->references('id')->on('journals')->onDelete('cascade');
            $table->index(['game_player_id', 'action_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('activation_discs');
    }
};
