<?php

namespace App\Console\Commands;

use App\Events\Phase1\SpecialistRecruited;
use App\Models\DefaultSpecialist;
use App\Models\Game;
use App\States\GameState;
use App\States\PlayerState;
use Illuminate\Console\Command;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\info;
use function Laravel\Prompts\select;
use function Laravel\Prompts\spin;
use function Laravel\Prompts\table;

class SpecialistSelect extends Command
{
    protected $signature = 'specialist:select {game_id : The game ID} {player_id : The player ID}';

    protected $description = 'Select a specialist for recruitment';

    public function handle(): int
    {
        $gameId = $this->argument('game_id');
        $playerId = $this->argument('player_id');

        try {
            $game = Game::with('players.user')->findOrFail($gameId);
            $player = $game->players->firstWhere('id', $playerId);

            if (! $player) {
                $this->error("Player {$playerId} not found in game {$gameId}.");

                return self::FAILURE;
            }
        } catch (\Exception $e) {
            $this->error("Game {$gameId} not found.");

            return self::FAILURE;
        }

        info("🌊 Specialist recruitment for {$game->mission->getMission()->name}");
        info("💼 Player: {$player->user->name} ({$player->user->email})");

        try {
            $gameState = GameState::load($gameId);
            $playerState = PlayerState::load($playerId);
        } catch (\Exception $e) {
            $this->error("Failed to load game state: {$e->getMessage()}");

            return self::FAILURE;
        }

        // Show current player status
        info('📊 Current expedition status:');
        table(['Attribute', 'Value'], [
            ['Reputation', $playerState->reputation],
            ['Recruitment Level', $playerState->getRecruitmentLevel()],
            ['Current Specialists', count($playerState->specialists)],
            ['Current Round', $gameState->current_round],
        ]);

        // Get available specialists
        $availableSpecialistIds = $gameState->getAvailableSpecialists() ?? [];

        if (empty($availableSpecialistIds)) {
            $this->error('No specialists available for recruitment.');

            return self::FAILURE;
        }

        $specialists = DefaultSpecialist::whereIn('id', $availableSpecialistIds)->get();

        if ($specialists->isEmpty()) {
            $this->error('No specialist data found.');

            return self::FAILURE;
        }

        // Show available specialists in enhanced table
        info('👥 Available specialists for hire:');
        $specialistData = [];
        $specialistOptions = [];

        foreach ($specialists as $specialist) {
            $canAfford = $playerState->getRecruitmentLevel() >= $specialist->reputation_requirement;
            $affordText = $canAfford ? '✅ Affordable' : '❌ Too expensive';
            $bonuses = ! empty($specialist->bonuses) ? $specialist->bonuses->map(fn ($b) => $b->value)->join(', ') : 'None';

            $specialistData[] = [
                $specialist->id,
                $specialist->name,
                $specialist->reputation_requirement,
                $affordText,
                $bonuses,
                $specialist->actions->map(fn ($a) => $a->value)->join(', '),
            ];

            $statusIcon = $canAfford ? '✅' : '❌';
            $specialistOptions[$specialist->id] = "{$statusIcon} {$specialist->name} (Level {$specialist->reputation_requirement})";
        }

        table(['ID', 'Name', 'Level Required', 'Status', 'Bonuses', 'Actions'], $specialistData);

        $specialistId = select(
            label: 'Select a specialist to recruit:',
            options: $specialistOptions,
            hint: 'Green checkmark means you can afford them'
        );

        $specialist = $specialists->firstWhere('id', $specialistId);

        if (! $specialist) {
            $this->error('Invalid specialist selection.');

            return self::FAILURE;
        }

        // Show detailed specialist info
        info("🎯 Selected: {$specialist->name}");
        info("🏅 Reputation requirement: {$specialist->reputation_requirement}");
        if (! empty($specialist->bonuses)) {
            info('🎁 Welcome bonuses: '.$specialist->bonuses->map(fn ($b) => $b->value)->join(', '));
        }
        info('⚙️ Available actions: '.$specialist->actions->map(fn ($a) => $a->value)->join(', '));

        $confirmed = confirm(
            label: 'Add this specialist to your expedition crew?',
            default: true,
            hint: 'They will bring their expertise and any welcome bonuses'
        );

        if (! $confirmed) {
            info('Recruitment cancelled - the search continues.');

            return self::SUCCESS;
        }

        try {
            // Recruit the specialist with enhanced feedback
            spin(
                callback: fn () => SpecialistRecruited::fire(
                    game_id: $gameId,
                    player_id: $playerId,
                    specialistId: $specialistId
                ),
                message: "Negotiating with {$specialist->name} and adding them to your crew..."
            );

            info('✅ Specialist recruited successfully!');
            info("🎉 {$specialist->name} has joined your expedition!");

            if (! empty($specialist->bonuses)) {
                info('🎁 Welcome bonuses received: '.$specialist->bonuses->map(fn ($b) => $b->value)->join(', '));
            }

            info("Use 'php artisan game:view {$gameId}' to see your updated expedition.");
        } catch (\AssertionError $e) {
            $this->error("Failed to recruit specialist: {$e->getMessage()}");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
