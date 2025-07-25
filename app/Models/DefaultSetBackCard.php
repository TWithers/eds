<?php

namespace App\Models;

use App\Enums\BonusType;
use Illuminate\Database\Eloquent\Model;
use Sushi\Sushi;

class DefaultSetBackCard extends Model
{
    use Sushi;

    protected $fillable = [
        'id',
        'title',
        'description',
        'effects',
        'penalty',
        'conditions',
        'image_path',
    ];

    protected $casts = [
        'id' => 'integer',
        'effects' => 'array',
        'penalty' => 'array',
        'conditions' => 'array',
    ];

    protected $rows = [
        // Data will be provided later
    ];
}