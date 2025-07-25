<?php

namespace App\Enums;

enum PhaseStages: string
{
    case Recruitment = 'recruitment';

    case Effort = 'effort';

    case Reassignment = 'reassignment';

    case SpecialistActivation = 'specialist_activation';

    case ActionSelection = 'action_selection';

    case ActionExecution = 'action_execution';

    case EndOfPhase = 'end_of_phase';
}
