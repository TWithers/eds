<?php

namespace App\Models;

use App\Enums\Action;
use App\Enums\Reward;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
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

    public function casts()
    {
        return [
            'id' => 'integer',
            'game_limit' => 'integer',
            'reputation_requirement' => 'integer',
            'bonuses' => AsEnumCollection::of(Reward::class),
            'actions' => AsEnumCollection::of(Action::class),
            'action_limit' => 'integer',
            'promotion' => 'array',
            'promotion_bonuses' => AsEnumCollection::of(Reward::class),
            'promotion_actions' => AsEnumCollection::of(Action::class),
        ];
    }

    public function getRows(): array
    {
        $jsonPath = resource_path('data/specialists.json');

        if (! file_exists($jsonPath)) {
            return [];
        }

        $json = file_get_contents($jsonPath);
        $data = json_decode($json, true);

        return array_map(function ($specialist) {
            $specialist['bonuses'] = json_encode($specialist['bonuses'] ?? []);
            $specialist['actions'] = json_encode($specialist['actions'] ?? []);
            $specialist['promotion_name'] = $specialist['promotion']['name'] ?? null;
            $specialist['promotion_bonuses'] = json_encode($specialist['promotion']['bonuses'] ?? []);
            $specialist['promotion_actions'] = json_encode($specialist['promotion']['actions'] ?? []);
            $specialist['promotion_action_limit'] = $specialist['promotion']['action_limit'] ?? 0;
            $specialist['promotion_file_name'] = $specialist['promotion']['file_name'] ?? null;
            $specialist['promotion_end_of_game_scoring'] = $specialist['promotion']['end_of_game_scoring'] ?? null;

            unset($specialist['promotion']);

            return $specialist;
        }, $data ?? []);
    }
}
