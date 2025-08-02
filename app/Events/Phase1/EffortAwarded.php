<?php

namespace App\Events\Phase1;

use App\Enums\Reward;
use App\Models\GamePlayer;
use App\States\PlayerState;
use Thunk\Verbs\Attributes\Autodiscovery\StateId;
use Thunk\Verbs\Event;

class EffortAwarded extends Event
{
    public function __construct(
        #[StateId(PlayerState::class)]
        public string $player_id,
    ) {}

    public function apply(PlayerState $state): void
    {
        $level = $state->getEffortLevel();
        for ($i = 0; $i < $level; $i++) {
            $state->grantReward(Reward::Disc);
        }

        ray("Effort has been awarded - the crew's hard work pays off! Player {$this->player_id} receives {$level} staging discs.");
    }

    public function handle(): void
    {
        GamePlayer::find($this->player_id)
            ->update([
                'staging_discs' => PlayerState::load($this->player_id)->staging_discs,
            ]);
    }
}
