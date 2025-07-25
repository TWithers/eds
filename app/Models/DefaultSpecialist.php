<?php

namespace App\Models;

use App\Enums\ActionType;
use App\Enums\BonusType;
use App\Enums\EndOfGameScoring;
use Illuminate\Database\Eloquent\Model;
use Sushi\Sushi;

class DefaultSpecialist extends Model
{
    use Sushi;

    protected $fillable = [
        'id',
        'name',
        'game_limit',
        'reputation_requirement',
        'bonuses',
        'actions',
        'action_limit',
        'file_name',
        'promotion',
    ];

    protected $casts = [
        'id' => 'integer',
        'game_limit' => 'integer',
        'reputation_requirement' => 'integer',
        'bonuses' => 'array',
        'actions' => 'array',
        'action_limit' => 'integer',
        'promotion' => 'array',
    ];

    public function getRows(): array
    {
        $jsonPath = resource_path('data/specialists.json');
        
        if (!file_exists($jsonPath)) {
            return [];
        }
        
        $json = file_get_contents($jsonPath);
        $data = json_decode($json, true);
        
        return $data ?: [];
    }
}