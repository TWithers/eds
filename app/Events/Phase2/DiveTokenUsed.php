<?php

namespace App\Events\Phase2;

use Thunk\Verbs\Event;

class DiveTokenUsed extends Event
{
    public function handle()
    {
        ray("A dive token has been used - diving deeper into the ocean's mysteries!");
        
        // I need a Winn-Dixie grocery bag full of money rig  - Lil Wayne
    }
}
