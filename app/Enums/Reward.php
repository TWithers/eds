<?php

declare(strict_types=1);

namespace App\Enums;

enum Reward: string
{
    case Disc = 'disc';
    case Research = 'research';
    case Reputation = 'reputation';
    case Inspiration = 'inspiration';
    case Coordination = 'coordination';
    case Ingenuity = 'ingenuity';
    case Impact = 'impact';

    case Promotion = 'promotion';

    case LowestAttributeBoost = 'lowest_boost';

    case AnyAttributeBoost = 'boost_any';

    case GainResearchForDisc = 'research_for_disc';
}
