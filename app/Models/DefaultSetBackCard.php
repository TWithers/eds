<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Sushi\Sushi;

class DefaultSetBackCard extends Model
{
    use Sushi;

    protected $guarded = [];

    protected $casts = [
        'id' => 'integer',
        'image_path' => 'string',
        'name' => 'string',
        'description' => 'string',
        'handler' => 'string',
    ];

    protected $rows = [
        [
            'id' => 1,
            'image_path' => 'resources/images/goals/setback_1.jpg',
            'name' => 'Exhaustion',
            'description' => 'Each player returns one dive token of their own from a research site of their choice to their Staging Area.',
            'handler' => 'ExhaustionHandler',
        ],
        [
            'id' => 2,
            'image_path' => 'resources/images/goals/setback_2.jpg',
            'name' => 'Tsunami',
            'description' => 'All players move all of their dive tokens two zones left... or as far as they can go. Players do not get the arrival bonus for moving.',
            'handler' => 'TsunamiHandler',
        ],
        [
            'id' => 3,
            'image_path' => 'resources/images/goals/setback_3.jpg',
            'name' => 'Volcanic Activity',
            'description' => 'All players move all of their dive tokens two zones up... or as far as they can go. Players do not get the arrival bonus for moving.',
            'handler' => 'VolcanicActivityHandler',
        ],
        [
            'id' => 4,
            'image_path' => 'resources/images/goals/setback_4.jpg',
            'name' => 'Protected Waters',
            'description' => 'Find the depth-3 zone with the most dive tokens. Return all tokens there to their owners\' Staging Areas and set aside any research vessels. Discard the zone and replace it with the top zone from the depth-3 stack. Place set-aside research vessels in the new zone.',
            'handler' => 'ProtectedWatersHandler',
        ],
        [
            'id' => 5,
            'image_path' => 'resources/images/goals/setback_5.jpg',
            'name' => 'Government Intervention',
            'description' => 'All players return one dive token from a depth-1 or depth-2 zone of their choice to their supply.',
            'handler' => 'GovernmentInterventionHandler',
        ],
        [
            'id' => 6,
            'image_path' => 'resources/images/goals/setback_6.jpg',
            'name' => 'Funding Shortage',
            'description' => 'Each player chooses one: Reduce your lowest Attribute by two, OR Flip a Senior Specialist to its Junior side. Do not gain any immediate bonuses. If there was a dive token on it, return the token to your supply.',
            'handler' => 'FundingShortageHandler',
        ],
    ];
}
