<?php

namespace App\Models;

use App\Enums\BonusType;
use App\Enums\JournalActionType;
use App\Enums\JournalType;
use Illuminate\Database\Eloquent\Model;
use Sushi\Sushi;

class DefaultJournal extends Model
{
    use Sushi;

    protected $fillable = [
        'id',
        'title',
        'research_cost',
        'symbol_types',
        'immediate_rewards',
        'end_game_points',
        'journal_actions',
        'image_path',
        'is_starter',
    ];

    protected $casts = [
        'id' => 'integer',
        'research_cost' => 'integer',
        'symbol_types' => 'array',
        'immediate_rewards' => 'array',
        'end_game_points' => 'integer',
        'journal_actions' => 'array',
        'is_starter' => 'boolean',
    ];

    public function getRows(): array
    {
        $jsonPath = resource_path('data/journals.json');
        
        if (!file_exists($jsonPath)) {
            return [];
        }
        
        $json = file_get_contents($jsonPath);
        $data = json_decode($json, true);
        
        return $data ?: [];
    }
}