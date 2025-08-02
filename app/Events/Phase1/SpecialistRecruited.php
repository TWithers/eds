<?php

namespace App\Events\Phase1;

use App\Enums\PlayerTurnPhases;
use App\Enums\TurnPhases;
use App\Events\PlayerRewarded;
use App\Models\DefaultSpecialist;
use App\Models\Specialist;
use App\States\GameState;
use App\States\PlayerState;
use Illuminate\Support\Str;
use Thunk\Verbs\Attributes\Autodiscovery\StateId;
use Thunk\Verbs\Event;
use Thunk\Verbs\Facades\Verbs;

class SpecialistRecruited extends Event
{
    protected ?DefaultSpecialist $specialist = null;

    public function __construct(
        #[StateId(GameState::class)]
        public string $game_id,
        #[StateId(PlayerState::class)]
        public string $player_id,
        public int $specialistId,
        public ?string $specialist_id = null
    ) {
        $this->specialist_id ??= Str::uuid7(); // Ensure specialist_id is nullable
    }

    public function validate(GameState $gameState, PlayerState $playerState): void
    {
        ray("Validating specialist recruitment for player {$this->player_id} attempting to recruit specialist {$this->specialistId}");

        assert(
            $gameState->current_player_id === $this->player_id,
            'Only the current player can recruit specialists'
        );

        assert(
            $gameState->turn_phase === TurnPhases::Preparation,
            'Specialists can only be recruited during the preparation phase'
        );

        assert($playerState->player_turn_phase === PlayerTurnPhases::Recruitment, 'Player must be in the recruitment phase to recruit specialists');

        assert(
            count($playerState->specialists) === $gameState->current_round,
            'Player must have the same number of specialists as the current round'
        );

        assert(
            in_array($this->specialistId, $gameState->getAvailableSpecialists()),
            'Specialist must be available in the specialist tray'
        );

        $specialistData = $this->getSpecialistData();
        assert(
            $playerState->getRecruitmentLevel() >= $specialistData['reputation_requirement'],
            "Player needs {$specialistData['reputation_requirement']} reputation but only has {$playerState->reputation}"
        );
    }

    public function apply(GameState $gameState, PlayerState $playerState): void
    {
        ray("Player {$this->player_id} successfully recruits specialist {$this->specialistId} - adding to their crew!");

        // Add specialist to player state (unactivated)
        $playerState->specialists[] = [
            'id' => $this->specialist_id,
            'specialist_id' => $this->specialistId,
            'promoted' => false,
            'activated' => false,
        ];

        // Remove specialist from the tray
        $gameState->specialist_tray = array_values(
            array_filter($gameState->specialist_tray, fn ($id) => $id !== $this->specialistId)
        );

        $playerState->player_turn_phase = PlayerTurnPhases::Effort;
    }

    public function handle(): void
    {
        ray("Creating specialist {$this->specialistId} in the database for player {$this->player_id}");

        Verbs::unlessReplaying(function () {
            Specialist::create([
                'id' => $this->specialist_id,
                'game_player_id' => $this->player_id,
                'specialist_id' => $this->specialistId,
                'is_promoted' => false,
                'is_activated' => false,
            ]);
        });
    }

    public function fired(): void
    {
        $specialistData = $this->getSpecialistData();

        if (! empty($specialistData->bonuses)) {
            ray("Specialist {$this->specialistId} brings welcome bonuses: ".$specialistData->bonuses->map(fn ($r) => $r->value)->join(', ').' - what a valuable addition to the crew!');

            PlayerRewarded::fire(
                player_id: $this->player_id,
                rewards: $specialistData->bonuses->toArray(),
            );
        } else {
            ray("Specialist {$this->specialistId} joins the expedition - their expertise will prove invaluable!");
        }
    }

    private function getSpecialistData(): DefaultSpecialist
    {
        $this->specialist ??= DefaultSpecialist::find($this->specialistId);

        return $this->specialist;
    }
}
