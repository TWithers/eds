<?php

namespace App\Events\Phase2;

use Thunk\Verbs\Event;

class ActionCompleted extends Event
{
    public function handle()
    {
        ray("An action has been completed - another step forward in the expedition!");
        
        // Most of yall don't get the picture unless the flash is on. - Lil Wayne
    }
}
