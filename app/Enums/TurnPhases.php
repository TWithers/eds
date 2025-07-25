<?php

namespace App\Enums;

enum TurnPhases: string
{
    case Preparation = 'preparation';

    case Activation = 'activation';

    case TurnEnd = 'turn_end';
}
