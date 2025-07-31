<?php

namespace App\Events\Phase2;

use Thunk\Verbs\Event;

class PlayerConserved extends Event
{
    public function handle()
    {
        ray("A player has chosen to conserve - sometimes restraint is the wisest action!");
        
        // Real G's move in silence like Lasagna - Lil Wayne
    }
}
