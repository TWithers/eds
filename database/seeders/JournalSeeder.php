<?php

namespace Database\Seeders;

use App\Models\Journal;
use Illuminate\Database\Seeder;

class JournalSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->createStarterJournals();
        $this->createRegularJournals();
    }

    /**
     * Create the 8 starter journals (anchor-backed)
     */
    private function createStarterJournals(): void
    {
        $starterJournals = [
            [
                'title' => 'Organic Coating for Deep-Sea Exploration',
                'research_cost' => 1,
                'field_symbols' => ['biology', 'technology'],
                'immediate_rewards' => ['research' => 1],
                'additional_benefits' => [],
                'image_path' => '/images/journals/journal-starter-1.jpg',
            ],
            [
                'title' => 'Uncounted Deep-Sea Organic Life',
                'research_cost' => 1,
                'field_symbols' => ['biology'],
                'immediate_rewards' => ['inspiration' => 1],
                'additional_benefits' => [],
                'image_path' => '/images/journals/journal-starter-2.jpg',
            ],
            [
                'title' => 'Optimizing Multi-Team Discovery Announcements',
                'research_cost' => 2,
                'field_symbols' => ['geology', 'technology'],
                'immediate_rewards' => ['reputation' => 1],
                'additional_benefits' => ['all_players_bonus' => ['inspiration' => 1]],
                'image_path' => '/images/journals/journal-starter-3.jpg',
            ],
            [
                'title' => 'Effective Communication of Ecosystem Risk',
                'research_cost' => 2,
                'field_symbols' => ['ecology', 'technology'],
                'immediate_rewards' => ['coordination' => 1],
                'additional_benefits' => [],
                'image_path' => '/images/journals/journal-starter-4.jpg',
            ],
            [
                'title' => 'Expanded Conservation Area of Effectiveness',
                'research_cost' => 1,
                'field_symbols' => ['ecology'],
                'immediate_rewards' => ['conservation_action' => true],
                'additional_benefits' => [],
                'image_path' => '/images/journals/journal-starter-5.jpg',
            ],
            [
                'title' => 'Mobile Technologies for Underwater Exploration',
                'research_cost' => 2,
                'field_symbols' => ['technology', 'geology'],
                'immediate_rewards' => ['ingenuity' => 1],
                'additional_benefits' => ['navigation_bonus' => true],
                'image_path' => '/images/journals/journal-starter-6.jpg',
            ],
            [
                'title' => 'Understanding Oceanic Shifts',
                'research_cost' => 2,
                'field_symbols' => ['geology'],
                'immediate_rewards' => ['research' => 2],
                'additional_benefits' => [],
                'image_path' => '/images/journals/journal-starter-7.jpg',
            ],
            [
                'title' => 'Real-time Comms with Swarm Camera Systems',
                'research_cost' => 3,
                'field_symbols' => ['technology'],
                'immediate_rewards' => ['ingenuity' => 1, 'coordination' => 1],
                'additional_benefits' => ['end_game_points' => 3],
                'image_path' => '/images/journals/journal-starter-8.jpg',
            ],
        ];

        foreach ($starterJournals as $journalData) {
            Journal::create([
                ...$journalData,
                'journal_type' => 'regular',
                'is_starter' => true,
            ]);
        }
    }

    /**
     * Create the 24 regular journals - placeholder data for now
     */
    private function createRegularJournals(): void
    {
        // Create 24 placeholder regular journals
        // These will be filled in with actual data from the journal-cards image
        for ($i = 1; $i <= 24; $i++) {
            Journal::create([
                'title' => "Regular Journal {$i}",
                'research_cost' => rand(1, 4),
                'field_symbols' => [['biology', 'ecology', 'geology', 'technology'][rand(0, 3)]],
                'immediate_rewards' => ['research' => 1],
                'additional_benefits' => [],
                'journal_type' => 'regular',
                'is_starter' => false,
                'image_path' => "/images/journals/journal-card-{$i}.jpg",
            ]);
        }
    }
}
