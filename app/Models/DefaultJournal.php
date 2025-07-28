<?php

namespace App\Models;

use App\Enums\Action;
use App\Enums\JournalSymbols;
use App\Enums\Reward;
use Illuminate\Database\Eloquent\Casts\AsEnumCollection;
use Illuminate\Database\Eloquent\Model;
use Sushi\Sushi;

class DefaultJournal extends Model
{
    use Sushi;

    public function casts()
    {
        return [
            'id' => 'integer',
            'research_cost' => 'integer',
            'symbol_types' => AsEnumCollection::of(JournalSymbols::class),
            'end_game_points' => 'integer',
            'journal_actions' => AsEnumCollection::of(Action::class),
            'is_starter' => 'boolean',
            'player_immediate_rewards' => AsEnumCollection::of(Reward::class),
            'others_immediate_rewards' => AsEnumCollection::of(Reward::class),
        ];
    }

    public function getRows(): array
    {
        $jsonPath = resource_path('data/journals.json');

        if (! file_exists($jsonPath)) {
            return [];
        }

        $json = file_get_contents($jsonPath);
        $data = json_decode($json, true);

        return array_map(function ($journal) {
            $journal['player_immediate_rewards'] = json_encode($journal['immediate_rewards']['player']);
            $journal['others_immediate_rewards'] = json_encode($journal['immediate_rewards']['others'] ?? []);
            unset($journal['immediate_rewards']);

            $journal['symbol_types'] = json_encode($journal['symbol_types']);
            $journal['journal_actions'] = json_encode($journal['journal_actions']);

            return $journal;
        }, $data ?? []);
    }
}
