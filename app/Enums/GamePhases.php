<?php

namespace App\Enums;

enum GamePhases: string
{
    case Creation = 'creation';

    case Setup = 'setup';

    case Playing = 'playing';

    case Completed = 'completed';

    case Abandoned = 'abandoned';
}
