<?php

declare(strict_types=1);

namespace App\Enums;

enum Action: string
{
    // Normal Actions
    case Travel = 'travel';
    case Sonar = 'sonar';
    case Dive = 'dive';
    case Conserve = 'conserve';

    case Journal = 'journal';

    // Unique Specialist Actions
    case CopyAnotherSpecialist = 'copy';

    // Journal Actions
    case DoubleDive = 'double_dive';
    case TravelExtra = 'travel_extra';
    case ConserveAtDepth = 'conserve_at_depth';
    case Promote = 'promote';

    case JournalSonar = 'sonar-3-5';

    // Dive Actions
    case ConserveForLess = 'conserve_for_less';
}
