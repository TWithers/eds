<?php

namespace App\Events\Phase2;

use App\Models\OceanBoard;
use App\Models\Vessel;
use App\States\PlayerState;
use Thunk\Verbs\Attributes\Autodiscovery\StateId;
use Thunk\Verbs\Event;

class VesselMoved extends Event
{
    public function __construct(
        #[StateId(PlayerState::class)]
        public string $player_id,
        public string $vessel_id,
        public string $ocean_board_id,
    ) {}

    public function validate(PlayerState $playerState): void
    {
        ray("Player {$this->player_id} wants to move vessel {$this->vessel_id} to ocean board {$this->ocean_board_id} - checking if this is a valid move");

        assert(
            isset($playerState->vessels[$this->vessel_id]),
            'Vessel must exist in player state'
        );

        assert(
            $playerState->vessels[$this->vessel_id]['ocean_board_id'] !== $this->ocean_board_id,
            'Vessel is not currently at that location'
        );
    }

    public function apply(PlayerState $playerState): void
    {
        ray("Vessel {$this->vessel_id} successfully navigates to ocean board {$this->ocean_board_id}");

        $playerState->vessels[$this->vessel_id]['ocean_board_id'] = $this->ocean_board_id;

        $playerState->vessel_to_launch = null;
    }

    public function handle(): void
    {
        ray("Player {$this->player_id}'s vessel {$this->vessel_id} location has been updated in the database");

        $state = $this->state(PlayerState::class);
        $vessel = Vessel::firstOrCreate(
            [
                'id' => $this->vessel_id,
            ],
            [
                'game_player_id' => $this->player_id,
                'ocean_board_id' => $this->ocean_board_id,
                'vessel_index' => array_search($this->vessel_id, array_keys($state->vessels)) + 1,
            ]
        );

        $vessel->update([
            'ocean_board_id' => $this->ocean_board_id,
        ]);
    }

    public function fired(): void
    {
        ray("Vessel {$this->vessel_id} arrives at ocean board {$this->ocean_board_id} - checking for arrival bonuses");

        $oceanBoard = OceanBoard::findOrFail($this->ocean_board_id)->defaultBoard;

        if (! empty($oceanBoard->arrival_bonus)) {
            ArrivalBonusAwarded::fire(
                player_id: $this->player_id,
                rewards: $oceanBoard->arrival_bonus->toArray(),
            );
        }
    }
}
