<?php

namespace App\Events\Phase2;

use Thunk\Verbs\Event;

class JournalChosen extends Event
{
    public function handle()
    {
        ray("A journal has been chosen - new knowledge and discoveries await!");
        
        // The best things in life are free, not cheap. - Lil Wayne
    }
}
