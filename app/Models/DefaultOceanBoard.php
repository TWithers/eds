<?php

namespace App\Models;

use App\Enums\BoardType;
use App\Enums\Reward;
use Illuminate\Database\Eloquent\Casts\ArrayObject;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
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

    protected function casts()
    {
        return [
            'id' => 'integer',
            'zone' => 'integer',
            'board_type' => BoardType::class,
            'discovery_bonus' => AsEnumCollection::of(Reward::class),
            'arrival_bonus' => AsEnumCollection::of(Reward::class),
            'features' => ArrayObject::class,
            'links' => 'collection',
            'sonar_groups' => 'collection',
        ];
    }

    public function getRows(): array
    {
        $jsonPath = resource_path('data/ocean-boards.json');

        if (! file_exists($jsonPath)) {
            return [];
        }

        $json = file_get_contents($jsonPath);
        $data = json_decode($json, true);

        return array_map(function ($board) {
            $board['discovery_bonus'] = json_encode($board['discovery_bonus'] ?? []);
            $board['arrival_bonus'] = json_encode($board['arrival_bonus'] ?? []);
            $board['features'] = json_encode($board['features'] ?? []);
            $board['links'] = json_encode($board['links'] ?? []);
            $board['sonar_groups'] = json_encode($board['sonar_groups'] ?? []);

            return $board;
        }, $data ?? []);
    }
}
