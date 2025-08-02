<?php

namespace App\Console\Commands;

use App\Events\Setup\PlayerJoined;
use App\Models\Game;
use App\Models\User;
use Illuminate\Console\Command;

use function Laravel\Prompts\info;
use function Laravel\Prompts\search;
use function Laravel\Prompts\select;
use function Laravel\Prompts\spin;
use function Laravel\Prompts\table;

class GameJoin extends Command
{
    protected $signature = 'game:join {game_id : The game ID to join}';

    protected $description = 'Join a player to an existing game';

    public function handle(): int
    {
        $gameId = $this->argument('game_id');

        try {
            $game = Game::with('players.user')->findOrFail($gameId);
        } catch (\Exception $e) {
            $this->error("Game {$gameId} not found.");

            return self::FAILURE;
        }

        info("🌊 Joining game: {$game->mission->getMission()->name}");
        info("Mode: {$game->mode} | Players: {$game->players->count()}/{$game->max_players}");

        if ($game->players->count() >= $game->max_players) {
            $this->error('Game is full!');

            return self::FAILURE;
        }

        // Show current players
        if ($game->players->count() > 0) {
            info('Current players:');
            $playerData = [];
            foreach ($game->players as $player) {
                $playerData[] = [
                    $player->user->name ?? 'Unknown',
                    $player->user->email,
                    ucfirst($player->player_color),
                ];
            }
            table(['Name', 'Email', 'Color'], $playerData);
        }

        // Search for user with enhanced search experience
        $userId = search(
            label: 'Search for the user to add to the game',
            placeholder: 'Type name or email to search...',
            options: function (string $value) {
                if (strlen($value) < 2) {
                    return [];
                }

                return User::where('name', 'like', "%{$value}%")
                    ->orWhere('email', 'like', "%{$value}%")
                    ->limit(10)
                    ->get()
                    ->mapWithKeys(fn ($user) => [
                        $user->id => "{$user->name} ({$user->email})",
                    ])
                    ->toArray();
            },
            hint: 'Search by name or email address'
        );

        $user = User::findOrFail($userId);

        // Check if user already in game
        if ($game->players->pluck('user_id')->contains($user->id)) {
            $this->error("User {$user->email} has already joined this game.");

            return self::FAILURE;
        }

        // Select player color with enhanced options
        $colorOptions = [
            'purple' => '🟣 Purple',
            'red' => '🔴 Red',
            'white' => '⚪ White',
            'yellow' => '🟡 Yellow',
        ];

        $takenColors = $game->players->pluck('player_color')->toArray();
        $availableColors = array_diff_key($colorOptions, array_flip($takenColors));

        if (empty($availableColors)) {
            $this->error('No colors available.');

            return self::FAILURE;
        }

        $playerColor = select(
            label: 'Select player color:',
            options: $availableColors,
            hint: 'Choose your expedition color'
        );

        // Join the game with spinner
        spin(
            message: 'Adding player to expedition crew...',
            callback: fn () => PlayerJoined::fire(
                game_id: $gameId,
                user_id: $user->id,
                player_color: $playerColor
            )
        );

        info('✅ Player joined successfully!');
        table(
            headers: ['Field', 'Value'],
            rows: [
                ['User', $user->name ?? 'Unknown'],
                ['Email', $user->email],
                ['Color', ucfirst($playerColor)],
                ['Players in Game', ($game->players->count() + 1)."/{$game->max_players}"],
            ]
        );

        $playersRemaining = $game->max_players - ($game->players->count() + 1);
        if ($playersRemaining > 0) {
            info("Need {$playersRemaining} more player(s) to start the game.");
            info("Use 'php artisan game:join {$gameId}' to add more players.");
        } else {
            info("Game is full! Use 'php artisan game:start {$gameId}' to begin.");
        }

        return self::SUCCESS;
    }
}
