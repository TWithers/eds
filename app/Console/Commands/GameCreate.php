<?php

namespace App\Console\Commands;

use App\Events\Setup\GameCreated;
use Illuminate\Console\Command;
use function Laravel\Prompts\info;
use function Laravel\Prompts\select;
use function Laravel\Prompts\spin;
use function Laravel\Prompts\table;

class GameCreate extends Command
{
    protected $signature = 'game:create';

    protected $description = 'Create a new game with mission selection, mode, and player count';

    public function handle(): int
    {
        info('🌊 Creating a new Endeavor game...');

        // Load missions from JSON
        $missions = $this->loadMissions();
        if (empty($missions)) {
            $this->error('No missions available. Please check missions.json file.');
            return self::FAILURE;
        }

        // Mission selection with enhanced display
        $missionOptions = [];
        foreach ($missions as $mission) {
            $playerRange = min($mission['player_count']) . '-' . max($mission['player_count']) . ' players';
            $missionOptions[$mission['id']] = "{$mission['name']} ({$playerRange})";
        }

        $missionId = select(
            label: 'Select a mission:',
            options: $missionOptions,
            hint: 'Choose your oceanic adventure'
        );

        $selectedMission = collect($missions)->firstWhere('id', $missionId);
        info("Selected: {$selectedMission['name']}");
        info($selectedMission['description']);

        // Mode selection
        $mode = select(
            label: 'Select game mode:',
            options: [
                'competitive' => 'Competitive - Race against other players',
                'cooperative' => 'Cooperative - Work together towards common goals',
                'solo' => 'Solo - Single player adventure'
            ],
            default: 'competitive',
            hint: 'This affects scoring and victory conditions'
        );

        // Player count selection
        $minPlayers = min($selectedMission['player_count']);
        $maxPlayers = max($selectedMission['player_count']);
        
        if ($mode === 'solo') {
            $playerCount = 1;
            info('Solo mode selected - player count set to 1');
        } else {
            $playerCountOptions = [];
            for ($i = $minPlayers; $i <= $maxPlayers; $i++) {
                $playerCountOptions[$i] = "{$i} player" . ($i > 1 ? 's' : '');
            }
            
            $playerCount = select(
                label: "Select number of players:",
                options: $playerCountOptions,
                default: $minPlayers,
                hint: "This mission supports {$minPlayers}-{$maxPlayers} players"
            );
        }

        // Create the game with spinner
        $event = spin(
            message: 'Creating game and setting up ocean decks...',
            callback: fn() => GameCreated::fire(
                mission: $missionId,
                mode: $mode,
                max_players: (int) $playerCount
            )
        );

        info('✅ Game created successfully!');
        table(
            headers: ['Field', 'Value'],
            rows: [
                ['Game ID', $event->game_id],
                ['Mission', $selectedMission['name']],
                ['Mode', ucfirst($mode)],
                ['Max Players', $playerCount],
            ]
        );

        info("Use 'php artisan game:join {$event->game_id}' to add players");

        return self::SUCCESS;
    }

    private function loadMissions(): array
    {
        $filePath = resource_path('data/missions.json');
        
        if (!file_exists($filePath)) {
            return [];
        }

        return json_decode(file_get_contents($filePath), true) ?: [];
    }
}