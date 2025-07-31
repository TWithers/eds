<?php

namespace App\Events\Phase1;

use Thunk\Verbs\Event;

class GoalDrawn extends Event
{
    public function handle()
    {
        ray("A goal card has been drawn - the expedition sets its sights on new objectives!");
        
        // Life is a beach, I'm just playin' in the sand. - Lil Wayne
    }
}
