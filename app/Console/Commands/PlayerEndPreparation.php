<?php

namespace App\Console\Commands;

use App\Events\Phase1\PlayerEndedPreparation;
use App\Models\Game;
use App\States\GameState;
use App\States\PlayerState;
use Illuminate\Console\Command;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\info;
use function Laravel\Prompts\spin;
use function Laravel\Prompts\table;

class PlayerEndPreparation extends Command
{
    protected $signature = 'player:end-preparation {game_id : The game ID}';

    protected $description = 'End the current player\'s preparation phase';

    public function handle(): int
    {
        $gameId = $this->argument('game_id');

        try {
            $game = Game::with('players.user')->findOrFail($gameId);
            $gameState = GameState::load($gameId);

            if (! $gameState->current_player_id) {
                $this->error('No current player found.');

                return self::FAILURE;
            }

            $currentPlayer = $game->players->firstWhere('id', $gameState->current_player_id);
            $playerState = PlayerState::load($gameState->current_player_id);
        } catch (\Exception $e) {
            $this->error("Game {$gameId} not found or state unavailable.");

            return self::FAILURE;
        }

        info("⏭️ Ending preparation phase for {$currentPlayer->user->name}");
        info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');

        // Show current game status
        info('📊 Current game status:');
        table(['Attribute', 'Value'], [
            ['Game', $game->mission->getMission()->name],
            ['Round', $gameState->current_round],
            ['Turn Phase', ucfirst($gameState->turn_phase->value)],
            ['Current Player', $currentPlayer->user->name],
            ['Player Turn Phase', ucfirst($playerState->player_turn_phase->value)],
        ]);

        // Show what will happen next
        $nextPlayerIndex = ($gameState->current_player_index + 1) % count($gameState->player_ids);
        $isLastPlayer = $gameState->current_player_index >= count($gameState->player_ids) - 1;

        if ($isLastPlayer) {
            info('🎯 This is the last player in preparation phase');
            info('⚡ After ending preparation, the game will move to activation phase');
            info('👥 All players will then take activation turns');
        } else {
            $nextPlayer = $game->players->firstWhere('id', $gameState->player_ids[$nextPlayerIndex]);
            info("👤 Next player: {$nextPlayer->user->name}");
            info('⏭️ They will start their preparation phase');
        }

        $confirmed = confirm(
            label: "End {$currentPlayer->user->name}'s preparation phase?",
            default: true,
            hint: 'This will advance the game turn order'
        );

        if (! $confirmed) {
            info('Preparation phase continues - no changes made.');

            return self::SUCCESS;
        }

        try {
            // End preparation with enhanced feedback
            spin(
                message: 'Finalizing preparation and advancing game state...',
                callback: fn () => PlayerEndedPreparation::fire(
                    game_id: $gameId,
                    player_id: $gameState->current_player_id
                )
            );

            $updatedGameState = GameState::load($gameId);

            info('✅ Preparation phase ended successfully!');
            info("🎉 {$currentPlayer->user->name} has completed their preparation!");

            if ($updatedGameState->turn_phase->value === 'activation') {
                info('⚡ All players have finished preparation - now entering activation phase!');
                $newCurrentPlayer = $game->players->firstWhere('id', $updatedGameState->current_player_id);
                info("👑 {$newCurrentPlayer->user->name} will start the activation phase");
            } else {
                $newCurrentPlayer = $game->players->firstWhere('id', $updatedGameState->current_player_id);
                info("👤 {$newCurrentPlayer->user->name} now begins their preparation phase");
            }

        } catch (\AssertionError $e) {
            $this->error("Failed to end preparation: {$e->getMessage()}");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
