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
        Schema::create('journals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('game_player_id');
            $table->integer('journal_id')->comment('References journals.json by ID');
            $table->boolean('action_1_activated')->nullable()->comment('First action has been used');
            $table->boolean('action_2_activated')->nullable()->comment('Second action has been used');
            $table->timestamps();

            $table->foreign('game_player_id')->references('id')->on('game_players')->onDelete('cascade');
            $table->index(['game_player_id', 'journal_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('journals');
    }
};
