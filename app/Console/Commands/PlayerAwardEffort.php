<?php

namespace App\Console\Commands;

use App\Events\Phase1\EffortAwarded;
use App\Models\Game;
use App\States\GameState;
use App\States\PlayerState;
use Illuminate\Console\Command;

use function Laravel\Prompts\info;
use function Laravel\Prompts\spin;
use function Laravel\Prompts\table;

class PlayerAwardEffort extends Command
{
    protected $signature = 'player:award-effort {player_id : The player ID to award effort to}';

    protected $description = 'Award effort to a player based on their inspiration level';

    public function handle(): int
    {
        $playerId = $this->argument('player_id');

        try {
            $playerState = PlayerState::load($playerId);

            // Find the game this player is in
            $gamePlayer = \App\Models\GamePlayer::with('game')->findOrFail($playerId);
            $game = $gamePlayer->game;
            $gameState = GameState::load($game->id);
        } catch (\Exception $e) {
            $this->error("Player {$playerId} not found or game state unavailable.");

            return self::FAILURE;
        }

        info("🏃‍♂️ Awarding effort to {$gamePlayer->user->name}");
        info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');

        // Show current player status
        info('📊 Current player status:');
        table(['Attribute', 'Value'], [
            ['Player', $gamePlayer->user->name],
            ['Inspiration', $playerState->inspiration],
            ['Effort Level', $playerState->getEffortLevel()],
            ['Current Staging Discs', $playerState->staging_discs],
            ['Discs to Gain', $playerState->getEffortLevel()],
        ]);

        info("⚡ Based on inspiration level {$playerState->inspiration}, player will receive {$playerState->getEffortLevel()} staging discs");

        try {
            // Award effort with enhanced feedback
            spin(
                message: 'Recognizing the crew\'s hard work and dedication...',
                callback: fn () => EffortAwarded::fire(
                    game_id: $game->id,
                    player_id: $playerId
                )
            );

            $updatedPlayerState = PlayerState::load($playerId);

            info('✅ Effort awarded successfully!');
            info("🎉 {$gamePlayer->user->name} gained {$playerState->getEffortLevel()} staging discs!");
            info("📊 New staging disc total: {$updatedPlayerState->staging_discs}");
            info('🎯 Player has moved to the reassignment phase');

        } catch (\AssertionError $e) {
            $this->error("Failed to award effort: {$e->getMessage()}");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
