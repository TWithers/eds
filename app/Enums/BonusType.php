<?php

namespace App\Enums;

enum BonusType: string
{
    case Disc = 'disc';
    case Reputation = 'reputation';
    case Impact = 'impact';
    case Coordination = 'coordination';
    case Inspiration = 'inspiration';
    case Ingenuity = 'ingenuity';
    case Research = 'research';
    case BoostAny = 'boost_any';
    case Promotion = 'promotion';
    case LowestBoost = 'lowest_boost';
}
