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
        Schema::table('games', function (Blueprint $table) {
            $table->dropColumn('game_state');
        });

        Schema::table('ocean_boards', function (Blueprint $table) {
            $table->dropColumn('board_state');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->json('game_state')->comment('Current phase state and context');
        });

        Schema::table('ocean_boards', function (Blueprint $table) {
            $table->json('board_state')->comment('Current state of this board');
        });
    }
};
