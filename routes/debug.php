<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Only load debug routes in development environment
if (! app()->environment('production')) {
    Route::middleware(['auth', 'Laravel\WorkOS\Http\Middleware\ValidateSessionWithWorkOS'])->group(function () {
        // App Pieces Debug Routes
        Route::prefix('debug')->name('debug.')->group(function () {
            Route::get('/main-canvas', function () {
                return Inertia::render('Debug/MainCanvas');
            })->name('main-canvas');

            Route::get('/3d-pieces', function () {
                return Inertia::render('Debug/3DPieces');
            })->name('3d-pieces');

            Route::get('/2d-pieces', function () {
                return Inertia::render('Debug/2DPieces');
            })->name('2d-pieces');

            Route::get('/card-animations', function () {
                return Inertia::render('Debug/CardAnimations');
            })->name('card-animations');

            Route::get('/advanced-card-animations', function () {
                return Inertia::render('Debug/AdvancedCardAnimations');
            })->name('advanced-card-animations');

            Route::get('/combined-canvas-test', function () {
                return Inertia::render('Debug/CombinedCanvasTest');
            })->name('combined-canvas-test');

            Route::get('/player-board-test/{color?}', function ($color = null) {
                return Inertia::render('Debug/PlayerBoardTest', [
                    'playerColor' => $color
                ]);
            })->name('player-board-test');

            Route::get('/mission-impact-board', function () {
                return Inertia::render('Debug/MissionImpactBoard');
            })->name('mission-impact-board');
        });
    });
}