<?php

namespace App\Enums;

enum GamePhases: string
{
    case Creation = 'creation';

    case Setup = 'setup';

    case InProgress = 'in_progress';

    case Scoring = 'scoring';

    case End = 'end';
}
