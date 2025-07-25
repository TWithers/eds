<?php

namespace App\States;

use Thunk\Verbs\State;

class OceanBoardState extends State
{
    public string $game_id;

    public array $available_features = [];

    public array $dive_tokens = [];

    public array $current_vessels = [];

    public array $next_sonar_features = [];
}
