<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

describe('Board Editor Inertia Integration', function () {
    beforeEach(function () {
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    });

    it('can save board data via inertia post request without csrf errors', function () {
        // Ensure the zone file exists
        $zonePath = resource_path('data/ocean-boards-zone-1.json');
        $zoneData = [
            'zone' => 1,
            'boards' => [
                [
                    'id' => 'zone-1-board-1',
                    'name' => 'Test Board',
                    'board_type' => 'standard',
                    'depth' => 1,
                    'image_path' => '/test.jpg',
                    'features' => [],
                ],
            ],
        ];

        if (! File::exists(dirname($zonePath))) {
            File::makeDirectory(dirname($zonePath), 0755, true);
        }
        File::put($zonePath, json_encode($zoneData, JSON_PRETTY_PRINT));

        // Test data to save
        $boardData = [
            'id' => 'zone-1-board-1',
            'name' => 'Updated Test Board',
            'board_type' => 'standard',
            'depth' => 1,
            'image_path' => '/test.jpg',
            'features' => [
                [
                    'type' => 'journal_site',
                    'position' => 1,
                    'coordinates' => ['x' => 100, 'y' => 200],
                ],
            ],
            'notes' => 'Updated via Inertia test',
        ];

        // Make the request using Inertia
        $response = $this->post('/game/board-editor/save', [
            'zone' => 1,
            'boardData' => $boardData,
        ]);

        // Should redirect back with success message (Inertia pattern)
        $response->assertRedirect();
        $response->assertSessionHas('success', 'Board saved successfully');

        // Verify the file was updated
        $updatedZoneData = json_decode(File::get($zonePath), true);
        $updatedBoard = $updatedZoneData['boards'][0];

        expect($updatedBoard['name'])->toBe('Updated Test Board');
        expect($updatedBoard['notes'])->toBe('Updated via Inertia test');
        expect($updatedBoard['features'])->toHaveCount(1);
        expect($updatedBoard['features'][0]['type'])->toBe('journal_site');
    });

    it('returns errors for invalid zone data', function () {
        $response = $this->post('/game/board-editor/save', [
            'zone' => 999, // Non-existent zone
            'boardData' => ['id' => 'test'],
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['error' => 'Zone file not found']);
    });

    it('returns errors for missing data', function () {
        $response = $this->post('/game/board-editor/save', [
            // Missing required fields
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['error' => 'Missing required data']);
    });

    it('handles board not found in zone data', function () {
        // Create a zone file without the board we're trying to update
        $zonePath = resource_path('data/ocean-boards-zone-2.json');
        $zoneData = [
            'zone' => 2,
            'boards' => [
                [
                    'id' => 'zone-2-board-1',
                    'name' => 'Different Board',
                ],
            ],
        ];

        if (! File::exists(dirname($zonePath))) {
            File::makeDirectory(dirname($zonePath), 0755, true);
        }
        File::put($zonePath, json_encode($zoneData, JSON_PRETTY_PRINT));

        $response = $this->post('/game/board-editor/save', [
            'zone' => 2,
            'boardData' => ['id' => 'non-existent-board'],
        ]);

        $response->assertRedirect();
        $response->assertSessionHasErrors(['error' => 'Board not found in zone data']);
    });
});
