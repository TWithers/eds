<?php

namespace App\Events;

use App\Events\Phase2\VesselMoved;
use App\Models\GamePlayer;
use App\States\PlayerState;
use Thunk\Verbs\Attributes\Autodiscovery\StateId;
use Thunk\Verbs\Event;

class PlayerRewarded extends Event
{
    public function __construct(
        #[StateId(PlayerState::class)]
        public string $player_id,
        public array $rewards,
    ) {}

    public function apply(PlayerState $playerState)
    {
        ray("Player {$this->player_id} is earning their rewards: ".implode(', ', array_map(fn ($r) => $r->value, $this->rewards)));

        // Apply the rewards to the player state
        foreach ($this->rewards as $reward) {
            $playerState->grantReward($reward);
        }
    }

    public function handle()
    {
        ray("Player {$this->player_id}'s achievements have been permanently recorded in their player profile");

        $state = $this->state(PlayerState::class);
        GamePlayer::findOrFail($this->player_id)
            ->update([
                'staging_discs' => $state->staging_discs,
                'research' => $state->research,
                'reputation' => $state->reputation,
                'ingenuity' => $state->ingenuity,
                'coordination' => $state->coordination,
                'inspiration' => $state->inspiration,
            ]);
    }

    public function fired(): void
    {
        $playerState = PlayerState::load($this->player_id);

        if ($playerState->vessel_to_launch !== null) {
            ray("Player {$this->player_id} ingenuity leveled up and now is launching vessel {$playerState->vessel_to_launch}");
            $game = GamePlayer::with('game')->findOrFail($this->player_id)->game;
            $launchZoneBoard = $game->deploymentZone;
            VesselMoved::fire(
                player_id: $this->player_id,
                vessel_id: $playerState->vessel_to_launch,
                ocean_board_id: $launchZoneBoard->id
            );
        }
    }
}
