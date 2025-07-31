<?php

namespace App\Events\Phase1;

use Thunk\Verbs\Event;

class RecruitReassigned extends Event
{
    public function handle()
    {
        ray("A recruit has been reassigned to a new position - the crew adapts to changing needs!");
        
        // My hair is a minute too long. - Lil Wayne
    }
}
