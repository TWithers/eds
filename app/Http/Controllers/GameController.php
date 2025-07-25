<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\GamePlayer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;

class GameController extends Controller
{
    public function create()
    {
        return Inertia::render('games/Create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'mission' => 'required|integer|min:1|max:10',
            'max_players' => 'required|integer|min:1|max:4',
            'mode' => 'required|in:solo,competitive,cooperative',
            'name' => 'nullable|string|max:255',
        ]);

        // Auto-set mode for solo games
        if ($validated['max_players'] == 1) {
            $validated['mode'] = 'solo';
        }

        // Generate default name if not provided
        if (empty($validated['name'])) {
            $missionNames = [
                1 => 'The Call of the Ocean',
                2 => 'Coral Gardens',
                3 => 'Kelp Forest Expedition',
                4 => 'Abyssal Plains',
                5 => 'Thermal Vents',
                6 => 'Deep Trench Explorer',
                7 => 'Arctic Waters',
                8 => 'Midnight Zone',
                9 => 'Hadal Depths',
                10 => 'The Ultimate Challenge',
            ];

            $validated['name'] = $missionNames[$validated['mission']].' - '.ucfirst($validated['mode']);
        }

        // Create the game
        $game = Game::create([
            'mission' => $validated['mission'],
            'current_players' => 1,
            'status' => 'setup',
            'current_round' => 1,
            'current_phase' => 'preparation',
            'game_state' => [
                'max_players' => $validated['max_players'],
                'mode' => $validated['mode'],
                'name' => $validated['name'],
                'join_code' => Str::upper(Str::random(6)),
                'setup_complete' => false,
            ],
        ]);

        // Add the current user as the first player
        GamePlayer::create([
            'game_id' => $game->id,
            'user_id' => $request->user()->id,
            'player_color' => 'red', // First player gets red
            'turn_order' => 1,
            'is_active' => true,
            'staging_discs' => 0,
            'research' => 0,
            'reputation' => 0,
            'coordination' => 0,
            'inspiration' => 0,
            'ingenuity' => 0,
        ]);

        // Set the current player to the first player
        $game->update([
            'current_player_id' => $game->players()->first()->id,
        ]);

        // For solo games, skip waiting room and start the game immediately
        if ($validated['mode'] === 'solo') {
            // Start the game immediately for solo mode
            $game->update([
                'status' => 'playing',
                'current_round' => 1,
                'current_phase' => 'preparation',
                'started_at' => now(),
            ]);

            return redirect()->route('games.play', $game);
        }

        return redirect()->route('games.waiting-room', $game);
    }

    public function waitingRoom(Game $game)
    {
        // Ensure user is a player in this game
        $currentPlayer = $game->players()->where('user_id', auth()->id())->first();

        if (! $currentPlayer) {
            abort(403, 'You are not a player in this game.');
        }

        return Inertia::render('games/WaitingRoom', [
            'game' => $game->load('players.user'),
            'currentPlayer' => $currentPlayer,
            'joinUrl' => route('games.join', $game->game_state['join_code']),
            'canStart' => $currentPlayer->turn_order === 1 &&
                         $game->players()->count() === $game->game_state['max_players'],
        ]);
    }

    public function join(string $joinCode)
    {
        $game = Game::whereJsonContains('game_state->join_code', $joinCode)->firstOrFail();

        if ($game->status !== 'setup') {
            return redirect()->route('dashboard')->with('error', 'This game has already started or ended.');
        }

        // Check if user is already in the game
        $existingPlayer = $game->players()->where('user_id', auth()->id())->first();
        if ($existingPlayer) {
            return redirect()->route('games.waiting-room', $game);
        }

        // Check if game is full
        if ($game->players()->count() >= $game->game_state['max_players']) {
            return redirect()->route('dashboard')->with('error', 'This game is full.');
        }

        // Add player to game
        $availableColors = ['red', 'blue', 'yellow', 'purple'];
        $usedColors = $game->players()->pluck('player_color')->toArray();
        $nextColor = collect($availableColors)->diff($usedColors)->first();

        $nextTurnOrder = $game->players()->max('turn_order') + 1;

        GamePlayer::create([
            'game_id' => $game->id,
            'user_id' => auth()->id(),
            'player_color' => $nextColor,
            'turn_order' => $nextTurnOrder,
            'is_active' => true,
            'staging_discs' => 0,
            'research' => 0,
            'reputation' => 0,
            'coordination' => 0,
            'inspiration' => 0,
            'ingenuity' => 0,
        ]);

        // Update current player count
        $game->update([
            'current_players' => $game->players()->count(),
        ]);

        return redirect()->route('games.waiting-room', $game);
    }

    public function start(Game $game)
    {
        // Ensure user is the first player (game creator)
        $currentPlayer = $game->players()->where('user_id', auth()->id())->first();

        if (! $currentPlayer || $currentPlayer->turn_order !== 1) {
            abort(403, 'Only the game creator can start the game.');
        }

        // Ensure game is full or solo
        $requiredPlayers = $game->game_state['max_players'];
        if ($game->players()->count() !== $requiredPlayers) {
            return back()->with('error', 'Game must have all players before starting.');
        }

        // Start the game
        $game->update([
            'status' => 'playing',
            'game_state' => array_merge($game->game_state, [
                'setup_complete' => true,
                'started_at' => now(),
            ]),
        ]);

        return redirect()->route('games.play', $game);
    }

    public function play(Game $game)
    {
        // Ensure user is a player in this game
        $currentPlayer = $game->players()->where('user_id', auth()->id())->first();

        if (! $currentPlayer) {
            abort(403, 'You are not a player in this game.');
        }

        if ($game->status !== 'playing') {
            return redirect()->route('games.waiting-room', $game)->with('error', 'Game has not started yet.');
        }

        return Inertia::render('games/Play', [
            'game' => $game->load('players.user'),
            'currentPlayer' => $currentPlayer,
        ]);
    }
}
