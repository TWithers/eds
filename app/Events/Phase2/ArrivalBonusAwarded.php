<?php

namespace App\Events\Phase2;

use App\Events\PlayerRewarded;

class ArrivalBonusAwarded extends PlayerRewarded
{
    // This event extends PlayerRewarded and inherits all its functionality
    // for applying arrival bonuses when a vessel moves to a new board
}
