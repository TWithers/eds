<?php

namespace App\Enums;

enum JournalActionType: string
{
    case ConserveAtDepth = 'conserve_at_depth';
    case TravelExtra = 'travel_extra';
    case Promote = 'promote';
    case DoubleDive = 'double_dive';
    case Sonar = 'sonar';
}
