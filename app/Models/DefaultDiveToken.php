<?php

namespace App\Models;

use App\Enums\Action;
use App\Enums\Reward;
use Illuminate\Database\Eloquent\Model;
use Sushi\Sushi;

class DefaultDiveToken extends Model
{
    use Sushi;

    protected $fillable = [
        'id',
        'research',
        'count',
        'reward',
        'action',
    ];

    protected $casts = [
        'id' => 'integer',
        'research' => 'integer',
        'count' => 'integer',
        'reward' => Reward::class,
        'action' => Action::class,
    ];

    protected $rows = [
        [
            'id' => 1,
            'research' => 4,
            'count' => 2,
            'image_path' => '/images/dive-tokens/dive-token-1-2.jpg',
            'reward' => Reward::Promotion,
            'action' => null,
        ],
        [
            'id' => 2,
            'research' => 3,
            'count' => 2,
            'image_path' => '/images/dive-tokens/dive-token-2-2.jpg',
            'reward' => null,
            'action' => Action::Sonar,
        ],
        [
            'id' => 3,
            'research' => 4,
            'count' => 6,
            'image_path' => '/images/dive-tokens/dive-token-3-6.jpg',
            'reward' => null,
            'action' => null,
        ],
        [
            'id' => 4,
            'research' => 3,
            'count' => 2,
            'image_path' => '/images/dive-tokens/dive-token-4-2.jpg',
            'reward' => null,
            'action' => Action::Dive,
        ],
        [
            'id' => 5,
            'research' => 3,
            'count' => 2,
            'image_path' => '/images/dive-tokens/dive-token-5-2.jpg',

            'reward' => null,
            'action' => Action::Journal,
        ],
        [
            'id' => 6,
            'research' => 3,
            'count' => 4,
            'image_path' => '/images/dive-tokens/dive-token-6-4.jpg',
            'reward' => Reward::Disc,
            'action' => null,
        ],
        [
            'id' => 7,
            'research' => 3,
            'count' => 2,
            'image_path' => '/images/dive-tokens/dive-token-7-2.jpg',
            'reward' => Reward::LowestAttributeBoost,
            'action' => null,
        ],
        [
            'id' => 8,
            'research' => 3,
            'count' => 4,
            'image_path' => '/images/dive-tokens/dive-token-8-4.jpg',
            'reward' => Reward::Impact,
            'action' => null,
        ],
        [
            'id' => 9,
            'research' => 4,
            'count' => 4,
            'image_path' => '/images/dive-tokens/dive-token-9-4.jpg',
            'reward' => Reward::AnyAttributeBoost,
            'action' => null,
        ],
        [
            'id' => 10,
            'research' => 3,
            'count' => 4,
            'image_path' => '/images/dive-tokens/dive-token-10-4.jpg',
            'reward' => null,
            'action' => Action::Travel,
        ],
        [
            'id' => 11,
            'research' => 3,
            'count' => 2,
            'image_path' => '/images/dive-tokens/dive-token-11-2.jpg',
            'reward' => Reward::GainResearchForDisc,
            'action' => null,
        ],
        [
            'id' => 12,
            'research' => 3,
            'count' => 2,
            'image_path' => '/images/dive-tokens/dive-token-12-2.jpg',
            'reward' => null,
            'action' => Action::ConserveForLess,
        ],
    ];

    public function hasAction(): bool
    {
        return $this->action !== null;
    }

    public function hasReward(): bool
    {
        return $this->reward !== null;
    }
}
