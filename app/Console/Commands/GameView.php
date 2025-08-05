<?php

namespace App\Console\Commands;

use App\Models\Game;
use App\Models\DefaultGoalCard;
use App\Models\DefaultSetBackCard;
use App\States\GameState;
use App\States\PlayerState;
use Illuminate\Console\Command;

use function Laravel\Prompts\info;
use function Laravel\Prompts\select;
use function Laravel\Prompts\table;

class GameView extends Command
{
    protected $signature = 'game:view {game_id? : The game ID to view}';

    protected $description = 'View current game and player state';

    protected $gameState;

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
            $this->error("Game {$gameId} not found or state unavailable.");

            return self::FAILURE;
        }

        $this->displayGameInfo($game, $gameState);
        $this->displayGoalsAndSetbacks($gameState);
        $this->displayVisibleJournals($gameState);
        $this->displayPlayerStats($game, $gameState);
        $this->offerPlayerView($game);

        return self::SUCCESS;
    }

    private function displayGameInfo(Game $game, GameState $gameState): void
    {
        info("🌊 {$game->mission->getMission()->name}");
        info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');

        $currentPlayerName = 'Unknown';
        if ($gameState->current_player_id) {
            $currentPlayer = $game->players->firstWhere('id', $gameState->current_player_id);
            $currentPlayerName = $currentPlayer?->user?->name ?? 'Unknown';
        }

        table(['Game Info', 'Value'], [
            ['Mission', $game->mission->getMission()->name],
            ['Mode', ucfirst($game->mode)],
            ['Phase', $this->getGamePhase($game->id)],
            ['Round', $gameState->current_round],
            ['Turn Phase', ucfirst($gameState->turn_phase->value)],
            ['Current Player', $currentPlayerName],
            ['Players', $game->players->count().'/'.$game->max_players],
        ]);
    }

    private function displayGoalsAndSetbacks(GameState $gameState): void
    {
        // Display current goals
        if (!empty($gameState->active_goals)) {
            info('🎯 Active Goals');
            info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');

            $goalData = [];
            foreach ($gameState->active_goals as $goalId) {
                try {
                    $goalCard = DefaultGoalCard::find($goalId);
                    $goalName = $goalCard ? $goalCard->name : "Goal Card #$goalId";
                    $goalData[] = [
                        $goalId,
                        $goalName,
                        'Active'
                    ];
                } catch (\Exception $e) {
                    $goalData[] = [
                        $goalId,
                        'Unknown Goal',
                        'Error'
                    ];
                }
            }

            table(['ID', 'Goal', 'Status'], $goalData);
        }

        // Display current setbacks
        if (!empty($gameState->active_setbacks)) {
            info('⚠️ Active Setbacks');
            info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');

            $setbackData = [];
            foreach ($gameState->active_setbacks as $setbackId) {
                try {
                    $setbackCard = DefaultSetBackCard::find($setbackId);
                    $setbackName = $setbackCard ? $setbackCard->name : "Setback Card #$setbackId";
                    $setbackData[] = [
                        $setbackId,
                        $setbackName,
                        'Active'
                    ];
                } catch (\Exception $e) {
                    $setbackData[] = [
                        $setbackId,
                        'Unknown Setback',
                        'Error'
                    ];
                }
            }

            table(['ID', 'Setback', 'Status'], $setbackData);
        }
    }

    private function displayVisibleJournals(GameState $gameState): void
    {
        if (!empty($gameState->active_journals)) {
            info('📰 Visible Journals');
            info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');

            $journalData = [];
            foreach ($gameState->active_journals as $journalId) {
                try {
                    // You can expand this to load actual journal data
                    $journalData[] = [
                        $journalId,
                        "Journal #$journalId",
                        'Visible'
                    ];
                } catch (\Exception $e) {
                    $journalData[] = [
                        $journalId,
                        'Unknown Journal',
                        'Error'
                    ];
                }
            }

            table(['ID', 'Journal', 'Status'], $journalData);
        }
    }

    private function displayPlayerStats(Game $game, GameState $gameState): void
    {
        info('📊 Expedition Crew Status');
        info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');

        $playerData = [];

        foreach ($game->players->sortBy('turn_order') as $player) {
            try {
                $playerState = PlayerState::load($player->id);

                $isCurrentPlayer = $gameState->current_player_id === $player->id ? '👑' : '';
                $specialists = count($playerState->specialists);
                $vessels = count(array_filter($playerState->vessels, fn ($v) => $v['ocean_board_id'] !== null));
                $totalVessels = count($playerState->vessels);

                $playerData[] = [
                    $isCurrentPlayer.' '.($player->user->name ?? 'Unknown'),
                    substr($player->id, 0, 8).'...',
                    ucfirst($player->player_color),
                    $playerState->reputation,
                    $playerState->inspiration,
                    $playerState->coordination,
                    $playerState->ingenuity,
                    $playerState->research,
                    $playerState->staging_discs,
                    "{$specialists}",
                    "{$vessels}/{$totalVessels}",
                ];
            } catch (\Exception $e) {
                ray($e);
                $playerData[] = [
                    $player->user->name ?? 'Unknown',
                    substr($player->id, 0, 8).'...',
                    ucfirst($player->player_color),
                    'N/A', 'N/A', 'N/A', 'N/A', 'N/A', 'N/A', 'N/A', 'N/A',
                ];
            }
        }

        table([
            'Player',
            'Player ID',
            'Color',
            'Rep',
            'Insp',
            'Coord',
            'Ing',
            'Research',
            'Discs',
            'Specialists',
            'Vessels',
        ], $playerData);

        // Show detailed specialist info for current player if game is in progress
        if ($gameState->current_player_id && $this->getGamePhase($game->id) === 'in_progress') {
            $this->displayCurrentPlayerDetails($game, $gameState);
        }
    }

    private function displayCurrentPlayerDetails(Game $game, GameState $gameState): void
    {
        try {
            $currentPlayer = $game->players->firstWhere('id', $gameState->current_player_id);
            $playerState = PlayerState::load($gameState->current_player_id);

            if (! $currentPlayer || ! $playerState) {
                return;
            }

            info("👑 Current Player: {$currentPlayer->user->name}");
            info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');

            // Show specialists
            if (! empty($playerState->specialists)) {
                info('🧑‍🔬 Expedition Specialists:');
                $specialistData = [];

                foreach ($playerState->specialists as $specialist) {
                    $status = [];
                    if ($specialist['promoted']) {
                        $status[] = 'Promoted';
                    }
                    if ($specialist['activated']) {
                        $status[] = 'Activated';
                    }
                    $statusText = implode(', ', $status) ?: 'Junior';

                    $specialistData[] = [
                        $specialist['specialist_id'],
                        'Specialist #'.$specialist['specialist_id'], // Would load name from data
                        $statusText,
                    ];
                }

                table(['ID', 'Name', 'Status'], $specialistData);
            }

            // Show vessels
            if (! empty($playerState->vessels)) {
                info('🚢 Expedition Fleet:');
                $vesselData = [];

                foreach ($playerState->vessels as $vesselId => $vessel) {
                    $location = $vessel['ocean_board_id'] ? "Ocean Board {$vessel['ocean_board_id']}" : 'Launch zone';
                    $vesselData[] = [
                        substr($vesselId, 0, 8).'...',
                        $location,
                    ];
                }

                table(['Vessel ID', 'Location'], $vesselData);
            }

            info("🎯 Use 'php artisan specialist:select {$game->id} {$currentPlayer->id}' to recruit specialists");
        } catch (\Exception $e) {
            // Silent fail - just don't show current player details
        }
    }

    private function selectGame(): ?string
    {
        $games = Game::with('players.user')
            ->orderBy('created_at', 'desc')
            ->get();

        if ($games->isEmpty()) {
            $this->error('No games found.');
            info("Use 'php artisan game:create' to create a new game.");

            return null;
        }

        info('Available expeditions to view:');

        $gameData = [];
        $gameOptions = [];

        foreach ($games as $game) {
            $missionName = $game->mission->getMission()->name ?? 'Unknown Mission';
            $playerCount = $game->players->count();
            $maxPlayers = $game->max_players;
            $phase = $this->getGamePhase($game->id);

            $gameData[] = [
                $game->id,
                $missionName,
                ucfirst($game->mode),
                $phase,
                "{$playerCount}/{$maxPlayers}",
                $game->created_at->format('M d, H:i'),
            ];

            $gameOptions[$game->id] = "{$missionName} ({$phase})";
        }

        table(['ID', 'Mission', 'Mode', 'Phase', 'Players', 'Created'], $gameData);

        return select(
            label: 'Select an expedition to view:',
            options: $gameOptions,
            hint: 'Choose which game state to examine'
        );
    }

    protected function getGamePhase(string $gameId): string
    {
        $this->gameState ??= GameState::load($gameId);

        return ucfirst($this->gameState->game_phase->value ?? 'unknown');
    }

    private function offerPlayerView(Game $game): void
    {
        if ($game->players->isEmpty()) {
            return;
        }

        info('');
        info('🔍 Player Details');
        info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');

        $playerOptions = ['skip' => 'Skip - No detailed view'];
        
        foreach ($game->players as $player) {
            $userName = $player->user?->name ?? 'Unknown User';
            $playerOptions[$player->id] = "{$userName} ({$player->player_color})";
        }

        $selectedPlayerId = select(
            label: 'View detailed player information?',
            options: $playerOptions,
            hint: 'Choose a player to examine their full expedition status'
        );

        if ($selectedPlayerId !== 'skip') {
            info('');
            info("Launching detailed player view for {$playerOptions[$selectedPlayerId]}...");
            $this->call('player:view', ['player_id' => $selectedPlayerId]);
        }
    }
}
