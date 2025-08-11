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

    /**
     * API method to create a new game (fires GameCreated event)
     */
    public function apiCreate(Request $request)
    {
        $validated = $request->validate([
            'mission' => 'required|string',
            'player_color' => 'required|string|in:purple,red,white,yellow',
            'mode' => 'required|string|in:solo,competitive,cooperative',
        ]);

        // Convert mission string to integer for database
        $missionNumber = str_replace('mission', '', $validated['mission']);
        
        // Fire the GameCreated event using Verbs - this handles all the business logic
        $event = \App\Events\Setup\GameCreated::fire(
            mission: (int) $missionNumber,
            mode: $validated['mode'] === 'cooperative' ? 'co-op' : $validated['mode'],
            max_players: 1, // Solo game
            host_user_id: auth()->id()
        );

        // The game is created by the Verbs event, no need to store additional metadata
        $game = Game::find($event->game_id);

        \Log::info('GameCreated Event Fired', [
            'game_id' => $event->game_id,
            'mission' => $validated['mission'],
            'mode' => $validated['mode'],
            'user_id' => auth()->id()
        ]);

        // Redirect to the GameLoading page
        return redirect()->route('games.loading', $game);
    }

    /**
     * API method for player to join a game (fires PlayerJoined event)
     */
    public function apiJoin(Request $request, Game $game)
    {
        $validated = $request->validate([
            'player_color' => 'required|string|in:purple,red,white,yellow',
        ]);

        // Check if user is already in the game
        $existingPlayer = $game->players()->where('user_id', auth()->id())->first();
        if ($existingPlayer) {
            return response()->json([
                'success' => true,
                'message' => 'Player already in game',
                'player_id' => $existingPlayer->id
            ]);
        }

        // Fire the PlayerJoined event using Verbs - this handles all the business logic
        $event = \App\Events\Setup\PlayerJoined::fire(
            game_id: $game->id,
            user_id: auth()->id(),
            player_color: $validated['player_color']
        );

        \Log::info('PlayerJoined Event Fired', [
            'game_id' => $game->id,
            'player_id' => $event->player_id,
            'user_id' => auth()->id(),
            'player_color' => $validated['player_color']
        ]);

        return response()->json([
            'success' => true,
            'game_id' => $game->id,
            'player_id' => $event->player_id,
            'player_color' => $validated['player_color'],
            'message' => 'Player joined successfully'
        ]);
    }

    /**
     * API method to start a game (fires GameStarted event)
     */
    public function apiStart(Game $game)
    {
        // Fire the GameStarted event using Verbs - this handles all the business logic
        $event = \App\Events\Setup\GameStarted::fire(
            game_id: $game->id
        );

        \Log::info('GameStarted Event Fired', [
            'game_id' => $game->id,
            'started_at' => now()->toISOString(),
            'player_count' => $game->fresh()->players()->count()
        ]);

        return response()->json([
            'success' => true,
            'game_id' => $game->id,
            'status' => 'playing',
            'message' => 'Game started successfully'
        ]);
    }

    /**
     * Show explore page with game data
     */
    public function explore(Game $game)
    {
        // Ensure user is a player in this game
        $currentPlayer = $game->players()->where('user_id', auth()->id())->first();

        if (! $currentPlayer) {
            abort(403, 'You are not a player in this game.');
        }

        // Load Verbs game state for additional game information
        $gameState = \App\States\GameState::load($game->id);
        
        // Prepare game data for frontend (console logging will happen in JS)
        $gameData = [
            'id' => $game->id,
            'mission' => 'mission' . $game->mission,
            'status' => $game->status->value,
            'phase' => $game->current_phase?->value,
            'round' => $game->current_round,
            'ended_at' => $game->ended_at,
            // Private data from Verbs state that should be logged but not sent to frontend in production
            'private_game_state' => [
                'game_phase' => $gameState->game_phase->value ?? null,
                'player_count' => $gameState->player_count ?? 0,
                'current_player_id' => $gameState->current_player_id ?? null,
            ],
        ];

        $playerData = [
            'id' => $currentPlayer->id,
            'user_id' => $currentPlayer->user_id,
            'color' => $currentPlayer->player_color,
            'turn_order' => $currentPlayer->turn_order,
            'is_active' => $currentPlayer->is_active,
            'resources' => [
                'staging_discs' => $currentPlayer->staging_discs,
                'research' => $currentPlayer->research,
                'reputation' => $currentPlayer->reputation,
                'coordination' => $currentPlayer->coordination,
                'inspiration' => $currentPlayer->inspiration,
                'ingenuity' => $currentPlayer->ingenuity,
            ],
            // Private data that should be logged but not sent to frontend in production
            'private_player_data' => $currentPlayer->toArray(),
        ];

        $missionData = [
            'number' => $game->mission,
            'name' => 'Mission ' . $game->mission . ': The Call of the Ocean',
            'selected_mission_key' => 'mission' . $game->mission,
        ];

        return Inertia::render('games/Explore', [
            'gameData' => $gameData,
            'playerData' => $playerData, 
            'missionData' => $missionData,
            'mission' => 'mission' . $game->mission,
            'playerColor' => $currentPlayer->player_color,
        ]);
    }
}
