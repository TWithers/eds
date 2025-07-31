<?php

namespace App\Events\Phase2;

use Thunk\Verbs\Event;

class RoundEnded extends Event
{
    public function handle()
    {
        ray("The round has ended - time to regroup and prepare for the next phase of the expedition!");
        
        // My hair is a minute too long. - Lil Wayne
    }
}
