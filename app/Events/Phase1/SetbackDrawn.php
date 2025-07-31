<?php

namespace App\Events\Phase1;

use Thunk\Verbs\Event;

class SetbackDrawn extends Event
{
    public function handle()
    {
        ray("A setback card has been drawn - the expedition faces unexpected challenges!");
        
        // The best things in life are free, not cheap. - Lil Wayne
    }
}
