<?php

namespace App\Console\Commands;

use App\Events\Phase1\SpecialistReassigned;
use App\Models\DefaultSpecialist;
use App\Models\GamePlayer;
use App\States\PlayerState;
use Illuminate\Console\Command;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\info;
use function Laravel\Prompts\multiselect;
use function Laravel\Prompts\spin;
use function Laravel\Prompts\table;

class PlayerReassignSpecialists extends Command
{
    protected $signature = 'player:reassign-specialists {player_id : The player ID to reassign specialists for}';

    protected $description = 'Reassign specialists for a player (deactivate them to recover staging discs)';

    public function handle(): int
    {
        $playerId = $this->argument('player_id');

        try {
            $playerState = PlayerState::load($playerId);
            $gamePlayer = GamePlayer::with('game')->findOrFail($playerId);
        } catch (\Exception $e) {
            $this->error("Player {$playerId} not found or state unavailable.");

            return self::FAILURE;
        }

        info("🔄 Specialist reassignment for {$gamePlayer->user->name}");
        info('━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━');

        // Show current player status
        info('📊 Current expedition status:');
        table(['Attribute', 'Value'], [
            ['Coordination', $playerState->coordination],
            ['Reassignment Level', $playerState->getReassignmentLevel()],
            ['Current Staging Discs', $playerState->staging_discs],
            ['Max Specialists to Reassign', $playerState->getReassignmentLevel()],
        ]);

        // Filter activated specialists
        $activatedSpecialists = array_filter($playerState->specialists, fn ($s) => $s['activated']);

        if (empty($activatedSpecialists)) {
            $this->error('No activated specialists available for reassignment.');

            return self::FAILURE;
        }

        // Show specialists table
        info('🧑‍🔬 Current specialists:');
        $specialistData = [];
        $specialistOptions = [];

        foreach ($playerState->specialists as $specialist) {
            $defaultSpecialist = DefaultSpecialist::find($specialist['specialist_id']);
            $status = [];
            if ($specialist['promoted']) {
                $status[] = 'Promoted';
            }
            if ($specialist['activated']) {
                $status[] = 'Activated';
            }
            $statusText = implode(', ', $status) ?: 'Junior';

            $canReassign = $specialist['activated'] ? '✅' : '❌';

            $specialistData[] = [
                substr($specialist['id'], 0, 8).'...',
                $defaultSpecialist ? $defaultSpecialist->name : 'Unknown',
                $statusText,
                $canReassign.' '.($specialist['activated'] ? 'Can reassign' : 'Cannot reassign'),
            ];

            // Only add to options if activated
            if ($specialist['activated']) {
                $specialistName = $defaultSpecialist ? $defaultSpecialist->name : 'Unknown Specialist';
                $specialistOptions[$specialist['id']] = "{$specialistName} (Activated)";
            }
        }

        table(['ID', 'Name', 'Status', 'Available'], $specialistData);

        if (empty($specialistOptions)) {
            $this->error('No activated specialists available for reassignment.');

            return self::FAILURE;
        }

        // Multi-select specialists to reassign
        $selectedSpecialistIds = multiselect(
            label: 'Select specialists to reassign (deactivate):',
            options: $specialistOptions,
            hint: "You can select up to {$playerState->getReassignmentLevel()} specialists"
        );

        if (empty($selectedSpecialistIds)) {
            info('No specialists selected for reassignment.');

            return self::SUCCESS;
        }

        // Validate selection count
        if (count($selectedSpecialistIds) > $playerState->getReassignmentLevel()) {
            $this->error("Cannot reassign more than {$playerState->getReassignmentLevel()} specialists (your coordination level).");

            return self::FAILURE;
        }

        // Show selection summary
        info('📋 Reassignment summary:');
        $summaryData = [];
        foreach ($selectedSpecialistIds as $specialistId) {
            $specialist = collect($playerState->specialists)->firstWhere('id', $specialistId);
            $defaultSpecialist = DefaultSpecialist::find($specialist['specialist_id']);
            $summaryData[] = [
                substr($specialistId, 0, 8).'...',
                $defaultSpecialist ? $defaultSpecialist->name : 'Unknown',
                'Will be deactivated (+1 staging disc)',
            ];
        }
        table(['ID', 'Name', 'Effect'], $summaryData);

        info('🎯 Total staging discs to gain: '.count($selectedSpecialistIds));
        info('📊 New staging disc total: '.($playerState->staging_discs + count($selectedSpecialistIds)));

        $confirmed = confirm(
            label: 'Proceed with specialist reassignment?',
            default: true,
            hint: 'This will deactivate the selected specialists and grant staging discs'
        );

        if (! $confirmed) {
            info('Reassignment cancelled - the crew remains in their current positions.');

            return self::SUCCESS;
        }

        try {
            // Reassign specialists with enhanced feedback
            spin(
                message: 'Reorganizing the crew and updating assignments...',
                callback: fn () => SpecialistReassigned::fire(
                    game_id: $gamePlayer->game_id,
                    player_id: $playerId,
                    specialist_ids: $selectedSpecialistIds
                )
            );

            info('✅ Specialists reassigned successfully!');
            info("🔄 {$gamePlayer->user->name} has reassigned ".count($selectedSpecialistIds).' specialists!');
            info('📊 Gained '.count($selectedSpecialistIds).' staging discs from the reorganization');
            info('🎯 Player has completed preparation and is ready for the next phase');

        } catch (\AssertionError $e) {
            $this->error("Failed to reassign specialists: {$e->getMessage()}");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
