<?php

namespace App\Events\Phase2;

use Thunk\Verbs\Event;

class RecruitUpgraded extends Event
{
    public function handle()
    {
        ray("A recruit has been upgraded - their skills have grown stronger!");
        
        // Most of yall don't get the picture unless the flash is on. - Lil Wayne
    }
}
