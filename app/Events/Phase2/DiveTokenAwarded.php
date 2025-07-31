<?php

namespace App\Events\Phase2;

use Thunk\Verbs\Event;

class DiveTokenAwarded extends Event
{
    public function handle()
    {
        ray("A dive token has been awarded - the depths await exploration!");
        
        // I am the beast. Feed me rappers or feed me beats. - Lil Wayne
    }
}
