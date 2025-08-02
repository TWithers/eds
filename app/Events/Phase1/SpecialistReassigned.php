<?php

namespace App\Events\Phase1;

use App\Enums\PlayerTurnPhases;
use App\Enums\TurnPhases;
use App\Models\GamePlayer;
use App\Models\Specialist;
use App\States\GameState;
use App\States\PlayerState;
use Thunk\Verbs\Attributes\Autodiscovery\StateId;
use Thunk\Verbs\Event;
use Thunk\Verbs\Facades\Verbs;

class SpecialistReassigned extends Event
{
    public function __construct(
        #[StateId(PlayerState::class)]
        public string $player_id,
        public array $specialist_ids
    ) {}

    public function validate(GameState $gameState, PlayerState $playerState): void
    {
        ray("Validating specialist reassignment for player {$this->player_id} attempting to reassign specialists: ".implode(', ', $this->specialist_ids));

        assert(
            $gameState->current_player_id === $this->player_id,
            'Only the current player can reassign specialists'
        );

        assert(
            $gameState->turn_phase === TurnPhases::Preparation,
            'Specialists can only be reassigned during the preparation phase'
        );

        assert($playerState->player_turn_phase === PlayerTurnPhases::Reassignment,
            'Player must be in the reassignment phase to reassign specialists'
        );

        assert(
            $playerState->getReassignmentLevel() >= count($this->specialist_ids),
            "Player's reassignment level ({$playerState->getReassignmentLevel()}) must be at least the number of specialists being reassigned (".count($this->specialist_ids).')'
        );

        // Validate that player has all the specialists
        $playerSpecialistIds = array_column($playerState->specialists, 'id');
        foreach ($this->specialist_ids as $specialistId) {
            assert(
                in_array($specialistId, $playerSpecialistIds),
                "Player does not have specialist with ID {$specialistId}"
            );
        }

        // Validate that all specialists are activated
        foreach ($playerState->specialists as $specialist) {
            if (in_array($specialist['id'], $this->specialist_ids)) {
                assert(
                    $specialist['activated'],
                    "Specialist {$specialist['id']} must be activated to be reassigned"
                );
            }
        }
    }

    public function apply(PlayerState $playerState): void
    {
        ray("Player {$this->player_id} successfully reassigns specialists - deactivating them and recovering staging discs!");

        $discsGained = 0;

        // Deactivate specialists and count staging discs gained
        foreach ($playerState->specialists as &$specialist) {
            if (in_array($specialist['id'], $this->specialist_ids)) {
                if ($specialist['activated']) {
                    $specialist['activated'] = false;
                    $discsGained++;
                }
            }
        }

        // Grant staging discs for each deactivated specialist
        $playerState->staging_discs += $discsGained;

        $playerState->player_turn_phase = PlayerTurnPhases::PreparationComplete;

        ray("Player recovered {$discsGained} staging discs from reassigning specialists");
    }

    public function handle(): void
    {
        ray("Updating specialist activation status in the database for player {$this->player_id}");

        Verbs::unlessReplaying(function () {
            // Update specialists in database
            foreach ($this->specialist_ids as $specialistId) {
                Specialist::where('id', $specialistId)->update([
                    'is_activated' => false,
                ]);
            }

            // Update player's staging discs in database
            $playerState = PlayerState::load($this->player_id);

            // Calculate total staging discs (this should match the state)
            $totalStagingDiscs = $playerState->staging_discs;

            // Update player's staging discs in the database model if needed
            GamePlayer::find($this->player_id)->update([
                'staging_discs' => $totalStagingDiscs,
            ]);
        });
    }
}
