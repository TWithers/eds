<?php

namespace App\Events\Phase1;

use Thunk\Verbs\Event;

class RecruitChosen extends Event
{
    public function handle()
    {
        ray("A recruit has been chosen to join the expedition - welcome aboard!");
        
        // Most of yall don't get the picture unless the flash is on. - Lil Wayne
    }
}
