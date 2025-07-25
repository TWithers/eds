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
        Schema::create('ocean_boards', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('game_id');
            $table->integer('ocean_board_id')->comment('References the JSON data id of the ocean board');
            $table->string('zone', 1)->comment('a, b, c, d, e (can be converted to x coordinate)');
            $table->integer('depth')->comment('Board placement position (y coordinate)');
            $table->json('board_state')->comment('Store the state of the different actions on the board');
            $table->timestamps();

            $table->foreign('game_id')->references('id')->on('games')->onDelete('cascade');
            $table->unique(['game_id', 'zone', 'depth']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ocean_boards');
    }
};
