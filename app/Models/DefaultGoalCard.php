<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Sushi\Sushi;

class DefaultGoalCard extends Model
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
            'image_path' => 'resources/images/goals/goal_1.jpg',
            'name' => 'Scholarly',
            'description' => 'Leftover Research - Score based on research tokens remaining from all players combined. Requires 6+ tokens for 1 player, scaling up to 30+ tokens for 5 players.',
            'handler' => 'ScholarlyHandler',
        ],
        [
            'id' => 2,
            'image_path' => 'resources/images/goals/goal_2.jpg',
            'name' => 'Thorough',
            'description' => 'Fully Completed Zones - Score based on zones in the ocean that are completely finished with no dive tokens, empty sonar track spots, conservation sites, or journal sites. Requires 4+ zones for 1 player, scaling up to 13+ zones for 5 players.',
            'handler' => 'ThoroughHandler',
        ],
        [
            'id' => 3,
            'image_path' => 'resources/images/goals/goal_3.jpg',
            'name' => 'Esteemed',
            'description' => 'Reputation + Inspiration - Score based on the combined value of all player reputation and inspiration tracks. Requires 22+ points for 1 player, scaling up to 82+ points for 5 players.',
            'handler' => 'EsteemedHandler',
        ],
        [
            'id' => 4,
            'image_path' => 'resources/images/goals/goal_4.jpg',
            'name' => 'Resourceful',
            'description' => 'Coordination + Ingenuity - Score based on the combined value of all player coordination and ingenuity attribute tracks. Requires 22+ points for 1 player, scaling up to 82+ points for 5 players.',
            'handler' => 'ResourcefulHandler',
        ],
        [
            'id' => 5,
            'image_path' => 'resources/images/goals/goal_5.jpg',
            'name' => 'Synergistic',
            'description' => 'Zones with at least one of each player - Score based on zones that contain dive tokens or research vessels from every player. Requires 11+ zones for 1 player, scaling down to 5+ zones for 5 players.',
            'handler' => 'SynergisticHandler',
        ],
        [
            'id' => 6,
            'image_path' => 'resources/images/goals/goal_6.jpg',
            'name' => 'Dedicated',
            'description' => 'Junior Specialists - Score based on the total number of junior specialists of all players combined. Requires 5+ specialists for 1 player, scaling up to 19+ specialists for 5 players.',
            'handler' => 'DedicatedHandler',
        ],
    ];
}
