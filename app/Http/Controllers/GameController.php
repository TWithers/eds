<?php

namespace App\Http\Controllers;

use App\Enums\GamePhases;
use App\Events\Setup\GameCreated;
use App\Events\Setup\GameStarted;
use App\Events\Setup\PlayerJoined;
use App\Models\Game;
use App\States\PlayerState;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Thunk\Verbs\Facades\Verbs;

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
            'player_color' => 'required|string|in:purple,red,white,yellow',
        ]);

        // Auto-set mode for solo games
        if ($validated['max_players'] == 1) {
            $validated['mode'] = 'solo';
        }

        $gameId = Str::uuid7()->toString();
        GameCreated::fire(
            game_id: $gameId,
            mission: (int) $validated['mission'],
            mode: $validated['mode'],
            max_players: $validated['max_players'],
            host_user_id: $request->user()->id,
        );

        Verbs::commit();

        PlayerJoined::fire(
            game_id: $gameId,
            user_id: $request->user()->id,
            player_color: $validated['player_color'],
        );

        if ($validated['mode'] === 'solo') {
            GameStarted::fire(
                game_id: $gameId
            );

            // For solo games, we can skip the waiting room and start immediately
            return redirect()->route('games.play', $gameId);
        }

        return redirect()->route('games.waiting-room', $gameId);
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
            'canStart' => $currentPlayer->turn_order === 1 &&
                         $game->players()->count() === $game->max_players,
        ]);
    }

    public function join(string $joinCode)
    {
        // For now, this method is not used as we use Verbs events
        // This is a legacy method that would need to be updated
        return redirect()->route('dashboard')->with('error', 'Please use the game creation flow instead.');
    }

    public function start(Game $game)
    {
        // Ensure user is the first player (game creator)
        $currentPlayer = $game->players()->where('user_id', auth()->id())->first();

        if (! $currentPlayer || $currentPlayer->turn_order !== 1) {
            abort(403, 'Only the game creator can start the game.');
        }

        // Ensure game is full or solo
        $requiredPlayers = $game->max_players;
        if ($game->players()->count() !== $requiredPlayers) {
            return back()->with('error', 'Game must have all players before starting.');
        }

        // Start the game
        $game->update([
            'status' => 'playing',
        ]);

        return redirect()->route('games.play', $game);
    }

    public function play(Game $game)
    {
        $game->load('players.user', 'oceanBoards.defaultBoard', 'oceanBoards.activationDiscs');
        // Ensure user is a player in this game
        $currentPlayer = $game->players()->where('user_id', auth()->id())->first();

        if (! $currentPlayer) {
            abort(403, 'You are not a player in this game.');
        }

        if ($game->status !== GamePhases::Playing) {
            return redirect()->route('games.waiting-room', $game)->with('error', 'Game has not started yet.');
        }

        $gs = $game->state;
        $oceanBoards = $game->oceanBoards->map(function ($board) {
            $board->current_state = $board->state->getPublicProperties();

            return $board;
        });

        return Inertia::render('games/Explore', [
            'gameData' => $gs->getPublicProperties(),
            'playerData' => PlayerState::load($currentPlayer->id)->getPublicProperties(),
            'oceanBoards' => $oceanBoards,
            'mission' => $game->mission->getMission()->id,
            'missionData' => $game->mission->getMission(),
            'currentPlayer' => $currentPlayer,
            'playerColor' => $currentPlayer->player_color,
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

        // Convert mission string to integer and validate
        if (! preg_match('/^mission([1-9]|10)$/', $validated['mission'], $matches)) {
            return back()->withErrors(['mission' => 'Invalid mission format. Must be mission1 through mission10.']);
        }

        $missionNumber = (int) $matches[1];

        // Fire the GameCreated event using Verbs - this handles all the business logic
        $event = \App\Events\Setup\GameCreated::fire(
            mission: (int) $missionNumber,
            mode: $validated['mode'] === 'cooperative' ? 'co-op' : $validated['mode'],
            max_players: 1, // Solo game
            host_user_id: auth()->id()
        );

        \Log::info('GameCreated Event Fired', [
            'game_id' => $event->game_id,
            'mission' => $validated['mission'],
            'mode' => $validated['mode'],
            'user_id' => auth()->id(),
        ]);

        // Redirect to the GameLoading page using the game_id directly from the event
        // No need to query the database since the event guarantees the game was created
        return redirect()->route('games.loading', $event->game_id);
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
                'player_id' => $existingPlayer->id,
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
            'player_color' => $validated['player_color'],
        ]);

        return response()->json([
            'success' => true,
            'game_id' => $game->id,
            'player_id' => $event->player_id,
            'player_color' => $validated['player_color'],
            'message' => 'Player joined successfully',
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
            'player_count' => $game->fresh()->players()->count(),
        ]);

        return response()->json([
            'success' => true,
            'game_id' => $game->id,
            'status' => 'playing',
            'message' => 'Game started successfully',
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

        // Full game data structure for frontend
        $gameData = [
            'id' => $game->id,
            'mission' => 'mission'.$game->getAttributes()['mission'], // Access raw database value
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

        $missionNumber = $game->getAttributes()['mission']; // Get raw database value

        $missionData = [
            'number' => $missionNumber,
            'name' => 'Mission '.$missionNumber.': The Call of the Ocean',
            'selected_mission_key' => 'mission'.$missionNumber,
        ];

        return Inertia::render('games/Explore', [
            'gameData' => $gameData,
            'playerData' => $playerData,
            'missionData' => $missionData,
            'mission' => 'mission'.$missionNumber,
            'playerColor' => $currentPlayer->player_color,
        ]);
    }
}
