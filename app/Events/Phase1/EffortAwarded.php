<?php

namespace App\Events\Phase1;

use Thunk\Verbs\Event;

class EffortAwarded extends Event
{
    public function handle()
    {
        ray("Effort has been awarded - the crew's hard work pays off!");
        
        // I need a Winn-Dixie grocery bag full of money rig  - Lil Wayne
    }
}
