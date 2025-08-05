<?php

namespace App\Console\Commands;

use App\Game\PlayerActions\PlayerActionService;
use App\Models\DefaultSpecialist;
use App\Models\Game;
use App\States\GameState;
use App\States\PlayerState;
use Illuminate\Console\Command;

use function Laravel\Prompts\info;
use function Laravel\Prompts\select;
use function Laravel\Prompts\table;

class PlayerAvailableActions extends Command
{
    protected $signature = 'player:available-actions 
                            {game_id : The game ID}
                            {--specialist= : Optional specialist ID to filter actions}';

    protected $description = 'Display available actions for the current player, optionally filtered by specialist';

    public function handle(): int
    {
        $gameId = $this->argument('game_id');
        $specialistId = $this->option('specialist');

        try {
            $game = Game::with('players.user')->findOrFail($gameId);
            $gameState = GameState::load($gameId);
        } catch (\Exception $e) {
            $this->error("Game {$gameId} not found or state unavailable.");
            return self::FAILURE;
        }

        if (!$gameState->current_player_id) {
            $this->error('No current player set in the game.');
            return self::FAILURE;
        }

        try {
            $playerState = PlayerState::load($gameState->current_player_id);
        } catch (\Exception $e) {
            $this->error("Player state not found for current player {$gameState->current_player_id}.");
            return self::FAILURE;
        }

        $this->displayGameContext($game, $gameState, $playerState);
        $this->displayPlayerResources($playerState);

        $service = new PlayerActionService();

        if ($specialistId) {
            $this->displaySpecialistActions($service, $playerState, $specialistId, $gameId);
        } else {
            $this->displayAllAvailableActions($service, $playerState, $gameId);
        }

        return self::SUCCESS;
    }

    private function displayGameContext(Game $game, GameState $gameState, PlayerState $playerState): void
    {
        info("🎮 Game #{$game->id} - Round {$gameState->current_round}");
        info("📍 Turn Phase: {$gameState->turn_phase->value}");
        info("👤 Current Player: {$gameState->current_player_id}");
        info("🔄 Player Turn Phase: {$playerState->player_turn_phase->value}");
        info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
    }

    private function displayPlayerResources(PlayerState $playerState): void
    {
        info('💰 Player Resources');
        
        $resourcesData = [
            ['Resource', 'Amount'],
            ['Staging Discs', $playerState->staging_discs],
            ['Research', $playerState->research],
            ['Reputation', $playerState->reputation],
            ['Inspiration', $playerState->inspiration],
            ['Coordination', $playerState->coordination],
            ['Ingenuity', $playerState->ingenuity],
        ];

        table($resourcesData[0], array_slice($resourcesData, 1));
        info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
    }

    private function displayAllAvailableActions(PlayerActionService $service, PlayerState $playerState, string $gameId): void
    {
        info('⚡ All Available Actions');
        
        $actions = $service->getAvailableActions($playerState->id, $gameId);

        if (empty($actions)) {
            info('No actions are currently available.');
            return;
        }

        $actionData = [['Action', 'Disc Cost', 'Research Cost', 'Target', 'Specialist', 'Rewards']];

        foreach ($actions as $action) {
            $actionData[] = [
                $action->action->value,
                $action->getDiscCost(),
                $action->getResearchCost() ?? '-',
                $action->getTargetDescription(),
                $action->getSpecialistId() ?? '-',
                $this->formatRewards($action->getRewards()),
            ];
        }

        table($actionData[0], array_slice($actionData, 1));
        
        info("📊 Total Available Actions: " . count($actions));
    }

    private function displaySpecialistActions(PlayerActionService $service, PlayerState $playerState, string $specialistId, string $gameId): void
    {
        // First, check if the specialist exists
        $specialist = collect($playerState->specialists)->firstWhere('id', $specialistId);
        
        if (!$specialist) {
            $this->error("Specialist {$specialistId} not found for this player.");
            $this->displayAvailableSpecialists($playerState);
            return;
        }

        info("🧙 Actions for Specialist: {$specialistId}");
        info("📋 Specialist Status: " . (($specialist['is_activated'] ?? false) ? 'Activated' : 'Available'));
        $actions = $this->getSpecialistActionsDisplay($specialist);
        info("🎯 Specialist Actions: " . $actions);
        info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');
        
        $actions = $service->getActionsForSpecialist($playerState->id, $specialistId, $gameId);

        if (empty($actions)) {
            if ($specialist['is_activated'] ?? false) {
                info('This specialist is already activated and cannot perform any actions this turn.');
            } else {
                info('No actions are currently available for this specialist.');
                info('This could be due to insufficient discs, research, or no vessels deployed to compatible ocean boards.');
            }
            return;
        }

        $actionData = [['Action', 'Disc Cost', 'Research Cost', 'Target', 'Rewards']];

        foreach ($actions as $action) {
            $actionData[] = [
                $action->action->value,
                $action->getDiscCost(),
                $action->getResearchCost() ?? '-',
                $action->getTargetDescription(),
                $this->formatRewards($action->getRewards()),
            ];
        }

        table($actionData[0], array_slice($actionData, 1));
        
        info("📊 Available Actions for Specialist: " . count($actions));
    }

    private function displayAvailableSpecialists(PlayerState $playerState): void
    {
        info('🧙 Available Specialists:');
        
        $specialistData = [['ID', 'Specialist ID', 'Status', 'Actions']];

        foreach ($playerState->specialists as $specialist) {
            $actions = $this->getSpecialistActionsDisplay($specialist);
            $specialistData[] = [
                $specialist['id'],
                $specialist['specialist_id'] ?? 'Unknown',
                ($specialist['is_activated'] ?? false) ? 'Activated' : 'Available',
                $actions,
            ];
        }

        if (count($specialistData) > 1) {
            table($specialistData[0], array_slice($specialistData, 1));
        } else {
            info('No specialists available.');
        }
    }

    private function formatRewards(array $rewards): string
    {
        if (empty($rewards)) {
            return '-';
        }

        return implode(', ', array_map(function ($reward) {
            if (is_string($reward)) {
                return $reward;
            }
            if (is_array($reward) && isset($reward['type'])) {
                return $reward['type'];
            }
            return 'Unknown';
        }, $rewards));
    }

    private function getSpecialistActionsDisplay(array $specialist): string
    {
        // If actions are already loaded in the array, use them
        if (isset($specialist['actions']) && is_array($specialist['actions'])) {
            return implode(', ', $specialist['actions']);
        }

        // Otherwise, load from DefaultSpecialist model using specialist_id
        $specialistId = $specialist['specialist_id'] ?? null;
        if ($specialistId === null) {
            return 'Unknown';
        }

        $defaultSpecialist = DefaultSpecialist::find($specialistId);
        if (!$defaultSpecialist) {
            return 'Unknown';
        }

        $isPromoted = $specialist['is_promoted'] ?? false;
        
        if ($isPromoted) {
            return $defaultSpecialist->promotion_actions->map(fn($action) => $action->value)->join(', ');
        } else {
            return $defaultSpecialist->actions->map(fn($action) => $action->value)->join(', ');
        }
    }
}