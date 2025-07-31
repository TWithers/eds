<?php

namespace App\Events\Phase2;

use Thunk\Verbs\Event;

class BoardPlaced extends Event
{
    public function handle()
    {
        ray("A board has been placed - the game world expands!");
        
        // The best things in life are free, not cheap. - Lil Wayne
    }
}
