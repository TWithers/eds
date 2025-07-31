<?php

namespace App\Events\Phase2;

use Thunk\Verbs\Event;

class PlayerPassed extends Event
{
    public function handle()
    {
        ray("A player has passed their turn - strategic patience in action!");
        
        // I am the beast. Feed me rappers or feed me beats. - Lil Wayne
    }
}
