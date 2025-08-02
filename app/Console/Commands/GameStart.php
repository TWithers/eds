<?php

namespace App\Console\Commands;

use App\Enums\GamePhases;
use App\Events\Setup\GameStarted;
use App\Models\Game;
use App\States\GameState;
use Illuminate\Console\Command;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\info;
use function Laravel\Prompts\select;
use function Laravel\Prompts\spin;
use function Laravel\Prompts\table;

class GameStart extends Command
{
    protected $signature = 'game:start {game_id? : The game ID to start}';

    protected $description = 'Start an existing game';

    public function handle(): int
    {
        $gameId = $this->argument('game_id');

        // If no game ID provided, show available games
        if (! $gameId) {
            $gameId = $this->selectGame();
            if (! $gameId) {
                return self::FAILURE;
            }
        }

        try {
            $game = Game::with('players.user')->findOrFail($gameId);
            $gameState = GameState::load($gameId);
        } catch (\Exception $e) {
            $this->error("Game {$gameId} not found.");

            return self::FAILURE;
        }

        info("🌊 Starting game: {$game->mission->getMission()->name}");
        info("Mode: {$game->mode} | Players: {$game->players->count()}/{$game->max_players}");

        // Validate game can be started
        if ($gameState->game_phase !== GamePhases::Setup) {
            $this->error('Game has already been started or completed.');

            return self::FAILURE;
        }

        if ($game->players->count() === 0) {
            $this->error('Cannot start game with no players.');

            return self::FAILURE;
        }

        if ($game->mode !== 'solo' && $game->players->count() < 2) {
            $this->error('Need at least 2 players for non-solo games.');

            return self::FAILURE;
        }

        // Show players
        info('Players ready for expedition:');
        $playerData = [];
        foreach ($game->players as $player) {
            $playerData[] = [
                $player->user->name ?? 'Unknown',
                $player->user->email,
                ucfirst($player->player_color),
            ];
        }
        table(['Name', 'Email', 'Color'], $playerData);

        $confirmed = confirm(
            label: 'Ready to launch the expedition?',
            default: true,
            hint: 'This will set up ocean boards and launch all vessels'
        );

        if (! $confirmed) {
            info('Game start cancelled.');

            return self::SUCCESS;
        }

        // Start the game with enhanced feedback
        spin(
            message: 'Launching expedition - setting up ocean boards and deploying vessels...',
            callback: fn () => GameStarted::fire(game_id: $gameId)
        );

        info('✅ Expedition launched successfully!');
        info('🌊 The ocean boards have been set up and all vessels have launched!');
        info('👥 Players can now begin recruiting specialists and planning their expeditions.');

        info("Use 'php artisan game:view {$gameId}' to see the current game state.");

        return self::SUCCESS;
    }

    private function selectGame(): ?string
    {
        $games = Game::with('players.user')
            ->where('game_phase', GamePhases::Setup->value)
            ->orderBy('created_at', 'desc')
            ->get();

        if ($games->isEmpty()) {
            $this->error('No games available to start.');
            info("Use 'php artisan game:create' to create a new game.");

            return null;
        }

        info('Available games ready to start:');

        // Show table first
        $gameData = [];
        $gameOptions = [];

        foreach ($games as $game) {
            $missionName = $game->mission->getMission()->name ?? 'Unknown Mission';
            $playerCount = $game->players->count();
            $maxPlayers = $game->max_players;
            $playersList = $game->players->pluck('user.name')->filter()->join(', ') ?: 'No players';

            $gameData[] = [
                $game->id,
                $missionName,
                ucfirst($game->mode),
                "{$playerCount}/{$maxPlayers}",
                $playersList,
                $game->created_at->format('M d, H:i'),
            ];

            $gameOptions[$game->id] = "{$missionName} ({$playerCount}/{$maxPlayers} players)";
        }

        table(['ID', 'Mission', 'Mode', 'Players', 'Player Names', 'Created'], $gameData);

        return select(
            label: 'Select a game to start:',
            options: $gameOptions,
            hint: 'Choose the expedition to launch'
        );
    }
}
