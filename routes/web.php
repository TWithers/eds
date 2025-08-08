<?php

use App\Models\Game;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\WorkOS\Http\Middleware\ValidateSessionWithWorkOS;

Route::get('/', fn () => Inertia::render('Welcome'));

Route::middleware([
    'auth',
    ValidateSessionWithWorkOS::class,
])->group(function () {
    Route::get('dashboard', function () {
        return Inertia::render('Dashboard');
    })->name('dashboard');

    // Game Management Routes
    Route::prefix('games')->name('games.')->group(function () {
        Route::get('create', [App\Http\Controllers\GameController::class, 'create'])->name('create');
        Route::post('/', [App\Http\Controllers\GameController::class, 'store'])->name('store');
        Route::get('{game}/waiting-room', [App\Http\Controllers\GameController::class, 'waitingRoom'])->name('waiting-room');
        Route::get('{game}/play', [App\Http\Controllers\GameController::class, 'play'])->name('play');
        Route::post('{game}/start', [App\Http\Controllers\GameController::class, 'start'])->name('start');
        Route::get('join/{joinCode}', [App\Http\Controllers\GameController::class, 'join'])->name('join');
        Route::get('explore', function (Request $request) {
            return Inertia::render('games/Explore', [
                'mission' => $request->query('mission', 'mission1'),
                'playerColor' => $request->query('color', 'purple')
            ]);
        })->name('explore');
    });

    Route::get('game/ocean-board', function () {
        return Inertia::render('Game/OceanBoard');
    })->name('game.ocean-board');

    Route::get('game/board-editor', function () {
        return Inertia::render('Game/BoardEditor');
    })->name('game.board-editor');

    Route::get('game/impact-board-demo', function () {
        return Inertia::render('Game/ImpactBoardDemo');
    })->name('game.impact-board-demo');

    Route::get('game/hex-grid-demo', function () {
        return Inertia::render('Game/HexGridDemo');
    })->name('game.hex-grid-demo');

    Route::get('game/mission-editor', function () {
        return Inertia::render('Game/MissionEditor');
    })->name('game.mission-editor');

    Route::get('api/zone-data/{zone}', function ($zone) {
        // Validate zone parameter
        if (! is_numeric($zone) || (int) $zone < 1 || (int) $zone > 5) {
            return response()->json(['error' => 'Invalid zone'], 400);
        }

        $zone = (int) $zone;

        $filePath = resource_path('data/ocean-boards.json');

        if (! file_exists($filePath)) {
            return response()->json(['error' => 'Ocean boards file not found'], 404);
        }

        $allBoards = json_decode(file_get_contents($filePath), true);

        if ($allBoards === null) {
            return response()->json(['error' => 'Invalid JSON data'], 500);
        }

        // Filter boards by zone
        $zoneBoards = array_filter($allBoards, function ($board) use ($zone) {
            return $board['zone'] == $zone;
        });

        // Reindex the array to ensure proper JSON array formatting
        $zoneBoards = array_values($zoneBoards);

        return response()->json(['boards' => $zoneBoards]);
    })->name('api.zone-data');

    Route::get('api/missions-data', function () {
        $filePath = resource_path('data/missions.json');

        if (! file_exists($filePath)) {
            return response()->json(['error' => 'Missions file not found'], 404);
        }

        $missionsData = json_decode(file_get_contents($filePath), true);

        if ($missionsData === null) {
            return response()->json(['error' => 'Invalid JSON data'], 500);
        }

        return response()->json($missionsData);
    })->name('api.missions-data');

    Route::get('api/ocean-boards-data', function () {
        $filePath = resource_path('data/ocean-boards.json');

        if (! file_exists($filePath)) {
            return response()->json(['error' => 'Ocean boards file not found'], 404);
        }

        $oceanBoardsData = json_decode(file_get_contents($filePath), true);

        if ($oceanBoardsData === null) {
            return response()->json(['error' => 'Invalid JSON data'], 500);
        }

        return response()->json($oceanBoardsData);
    })->name('api.ocean-boards-data');

    Route::post('game/board-editor/save', function (Request $request) {
        $zone = $request->input('zone');
        $boardData = $request->input('boardData');

        // Validate inputs
        if (! $zone || ! $boardData) {
            return back()->withErrors(['error' => 'Missing required data']);
        }

        // Read existing JSON file
        $filePath = resource_path('data/ocean-boards.json');
        if (! file_exists($filePath)) {
            return back()->withErrors(['error' => 'Ocean boards file not found']);
        }

        $allBoards = json_decode(file_get_contents($filePath), true);
        if ($allBoards === null) {
            return back()->withErrors(['error' => 'Invalid ocean boards data file']);
        }

        // Find and update the board
        $boardFound = false;
        foreach ($allBoards as &$board) {
            if ($board['id'] == $boardData['id']) {
                $board = array_merge($board, $boardData);
                $boardFound = true;
                break;
            }
        }

        if (! $boardFound) {
            return back()->withErrors(['error' => 'Board not found in ocean boards data']);
        }

        // Save back to file
        if (file_put_contents($filePath, json_encode($allBoards, JSON_PRETTY_PRINT)) === false) {
            return back()->withErrors(['error' => 'Failed to save ocean boards data']);
        }

        // Return success with flash message
        return to_route('game.board-editor')
            ->with('success', 'Ocean board saved successfully!');
    })->name('game.board-editor.save');

    Route::post('game/mission-editor/save', function (Request $request) {
        $missionData = $request->input('missionData');

        // Validate inputs
        if (! $missionData) {
            return back()->withErrors(['error' => 'Missing mission data']);
        }

        // Read existing JSON file
        $filePath = resource_path('data/missions.json');
        if (! file_exists($filePath)) {
            return back()->withErrors(['error' => 'Missions file not found']);
        }

        $allMissions = json_decode(file_get_contents($filePath), true);
        if ($allMissions === null) {
            return back()->withErrors(['error' => 'Invalid missions data file']);
        }

        // Find and update the mission
        $missionFound = false;
        foreach ($allMissions as &$mission) {
            if ($mission['id'] == $missionData['id']) {
                $mission = array_merge($mission, $missionData);
                $missionFound = true;
                break;
            }
        }

        if (! $missionFound) {
            return back()->withErrors(['error' => 'Mission not found in missions data']);
        }

        // Save back to file
        if (file_put_contents($filePath, json_encode($allMissions, JSON_PRETTY_PRINT)) === false) {
            return back()->withErrors(['error' => 'Failed to save missions data']);
        }

        // Return success with flash message
        return to_route('game.mission-editor')
            ->with('success', 'Mission saved successfully!');
    })->name('game.mission-editor.save');

    // Game API Routes
    Route::post('api/games', function (Request $request) {
        // For now, return a mock game creation response
        // TODO: Implement proper game creation logic
        return response()->json([
            'success' => true,
            'game_id' => 'game_' . uniqid(),
            'mission' => $request->input('mission', 'mission1'),
            'player_color' => $request->input('player_color', 'purple'),
            'mode' => $request->input('mode', 'solo')
        ]);
    })->name('api.games.create');

    Route::post('api/games/{gameId}/join', function (Request $request, $gameId) {
        // For now, return a mock join response
        // TODO: Implement proper player join logic
        return response()->json([
            'success' => true,
            'game_id' => $gameId,
            'player_color' => $request->input('player_color', 'purple'),
            'message' => 'Player joined successfully'
        ]);
    })->name('api.games.join');

    Route::post('api/games/{gameId}/start', function (Request $request, $gameId) {
        // For now, return a mock start response
        // TODO: Implement proper game start logic
        return response()->json([
            'success' => true,
            'game_id' => $gameId,
            'status' => 'started',
            'message' => 'Game started successfully'
        ]);
    })->name('api.games.start');

    // Impact Board API Routes
    Route::get('api/games/{game}/impact-board', function (Game $game) {
        $impactBoardService = new App\Services\Game\ImpactBoardService;

        // Get current player for this user
        $currentPlayer = $game->players()->where('user_id', auth()->id())->first();

        if (! $currentPlayer) {
            return response()->json(['error' => 'Player not found in this game'], 404);
        }

        $boardState = $impactBoardService->getBoardState($game);
        $reachableHexes = $impactBoardService->getReachableHexes($currentPlayer);

        return response()->json([
            'board_data' => $boardState['board_data'],
            'player_markers' => $boardState['player_markers'],
            'reachable_hexes' => $reachableHexes,
            'current_player' => [
                'name' => $currentPlayer->user->name,
                'color' => $currentPlayer->player_color,
            ],
        ]);
    })->name('api.games.impact-board');

    Route::post('api/games/{game}/impact-board/place-marker', function (Request $request, Game $game) {
        $impactBoardService = new App\Services\Game\ImpactBoardService;

        // Get current player for this user
        $currentPlayer = $game->players()->where('user_id', auth()->id())->first();

        if (! $currentPlayer) {
            return response()->json(['error' => 'Player not found in this game'], 404);
        }

        $hex = $request->input('hex');

        if (! $hex || ! isset($hex['q']) || ! isset($hex['r'])) {
            return response()->json(['error' => 'Invalid hex coordinates'], 400);
        }

        $result = $impactBoardService->placeImpactMarker($currentPlayer, $hex);

        if (! $result['success']) {
            return response()->json(['error' => $result['error']], 400);
        }

        return response()->json(['success' => true, 'marker_id' => $result['marker_id']]);
    })->name('api.games.impact-board.place-marker');
});

require __DIR__.'/settings.php';
require __DIR__.'/auth.php';
require __DIR__.'/debug.php';
