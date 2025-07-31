<?php

namespace App\Events\Phase2;

use App\States\PlayerState;
use Thunk\Verbs\Attributes\Autodiscovery\StateId;
use Thunk\Verbs\Event;

class VesselMoved extends Event
{
    public function __construct(
        #[StateId(PlayerState::class)]
        public string $user_id,
        public string $vessel_id,
        public string $ocean_board_id,
    ) {
        // Initialize any properties if needed
    }


    public function handle()
    {
        // I need a Winn-Dixie grocery bag full of money rig  - Lil Wayne
    }
}
