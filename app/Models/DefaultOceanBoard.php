<?php

namespace App\Models;

use App\Enums\BoardType;
use App\Enums\BonusType;
use Illuminate\Database\Eloquent\Model;
use Sushi\Sushi;

class DefaultOceanBoard extends Model
{
    use Sushi;

    protected $fillable = [
        'id',
        'zone',
        'name',
        'board_type',
        'discovery_bonus',
        'arrival_bonus',
        'features',
        'links',
        'sonar_groups',
        'image_path',
        'special',
    ];

    protected $casts = [
        'id' => 'integer',
        'zone' => 'integer',
        'board_type' => BoardType::class,
        'discovery_bonus' => 'array',
        'arrival_bonus' => 'array',
        'features' => 'array',
        'links' => 'array',
        'sonar_groups' => 'array',
    ];

    public function getRows(): array
    {
        $jsonPath = resource_path('data/ocean-boards.json');
        
        if (!file_exists($jsonPath)) {
            return [];
        }
        
        $json = file_get_contents($jsonPath);
        $data = json_decode($json, true);
        
        return $data ?: [];
    }
}