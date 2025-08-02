<?php

namespace App\Enums;

enum PlayerTurnPhases: string
{
    case Recruitment = 'recruitment';

    case Effort = 'effort';

    case Reassignment = 'reassignment';

    case PreparationComplete = 'preparation_complete';

    case Activation = 'activation';
}
