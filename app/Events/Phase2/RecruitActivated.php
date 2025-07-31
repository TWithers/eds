<?php

namespace App\Events\Phase2;

use Thunk\Verbs\Event;

class RecruitActivated extends Event
{
    public function handle()
    {
        ray("A recruit has been activated - their expertise is now available to the expedition!");
        
        // I need a Winn-Dixie grocery bag full of money rig  - Lil Wayne
    }
}
