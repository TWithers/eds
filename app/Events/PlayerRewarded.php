<?php

namespace App\Events;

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
        ray("Player {$this->player_id} is earning their rewards: " . implode(', ', array_map(fn($r) => $r->value, $this->rewards)));
        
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
}
