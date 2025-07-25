<?php

namespace App\Models;

use App\Enums\BonusType;
use Illuminate\Database\Eloquent\Model;
use Sushi\Sushi;

class DefaultGoalCard extends Model
{
    use Sushi;

    protected $fillable = [
        'id',
        'title',
        'description',
        'requirements',
        'rewards',
        'points',
        'is_cooperative',
        'image_path',
    ];

    protected $casts = [
        'id' => 'integer',
        'requirements' => 'array',
        'rewards' => 'array',
        'points' => 'integer',
        'is_cooperative' => 'boolean',
    ];

    protected $rows = [
        // Data will be provided later
    ];
}