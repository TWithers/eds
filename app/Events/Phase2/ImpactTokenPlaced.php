<?php

namespace App\Events\Phase2;

use Thunk\Verbs\Event;

class ImpactTokenPlaced extends Event
{
    public function handle()
    {
        ray("An impact token has been placed - marking humanity's presence in the ocean!");
        
        // You think you're calling shots, you got the wrong number. I love Benjamin Franklin more than his own mother. - Lil Wayne
    }
}
