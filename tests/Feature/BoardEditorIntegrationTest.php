<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

describe('Board Editor Complete Integration', function () {
    beforeEach(function () {
        // Create and authenticate a test user
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    });

    it('can perform complete workflow: load zone data via API, edit board, save changes', function () {
        // Step 1: Load zone data via API (simulating frontend loadZoneData function)
        $response = $this->get('/api/zone-data/1');
        $response->assertStatus(200);

        $zoneData = $response->json();
        expect($zoneData['zone'])->toBe(1);
        expect($zoneData['boards'])->toBeArray();

        // Get the first board to edit
        $originalBoard = $zoneData['boards'][0];

        // Step 2: Simulate frontend editing with bonus UI changes
        $editedBoard = $originalBoard;
        $editedBoard['name'] = 'Updated via Integration Test';
        $editedBoard['discovery_bonus'] = [
            'reputation' => 3,
            'inspiration' => 2,
            'research' => 1,
        ];
        $editedBoard['arrival_bonus'] = [
            'coordination' => 2,
            'dive_tokens' => 3,
        ];

        // Update some coordinates (simulating frontend coordinate editing)
        if (isset($editedBoard['features'][0])) {
            $editedBoard['features'][0]['coordinates'] = [
                'x' => 250,
                'y' => 300,
            ];
        }

        // Step 3: Save changes via save endpoint
        $saveResponse = $this->postJson('/game/board-editor/save', [
            'zone' => 1,
            'boardData' => $editedBoard,
        ]);

        $saveResponse->assertRedirect()
            ->assertSessionHas('success', 'Board saved successfully');

        // Step 4: Verify changes persisted by loading data again
        $verifyResponse = $this->get('/api/zone-data/1');
        $verifyResponse->assertStatus(200);

        $updatedZoneData = $verifyResponse->json();
        $updatedBoard = null;

        foreach ($updatedZoneData['boards'] as $board) {
            if ($board['id'] === $originalBoard['id']) {
                $updatedBoard = $board;
                break;
            }
        }

        expect($updatedBoard)->not->toBeNull();
        expect($updatedBoard['name'])->toBe('Updated via Integration Test');
        expect($updatedBoard['discovery_bonus'])->toBe([
            'reputation' => 3,
            'inspiration' => 2,
            'research' => 1,
        ]);
        expect($updatedBoard['arrival_bonus'])->toBe([
            'coordination' => 2,
            'dive_tokens' => 3,
        ]);

        if (isset($updatedBoard['features'][0])) {
            expect($updatedBoard['features'][0]['coordinates']['x'])->toBe(250);
            expect($updatedBoard['features'][0]['coordinates']['y'])->toBe(300);
        }

        // Step 5: Restore original data
        $filePath = resource_path('data/ocean-boards-zone-1.json');
        $restoredZoneData = $updatedZoneData;

        foreach ($restoredZoneData['boards'] as &$board) {
            if ($board['id'] === $originalBoard['id']) {
                $board = $originalBoard;
                break;
            }
        }

        File::put($filePath, json_encode($restoredZoneData, JSON_PRETTY_PRINT));
    });

    it('handles multiple zones correctly', function () {
        // Test that we can work with different zones
        for ($zone = 1; $zone <= 5; $zone++) {
            $response = $this->get("/api/zone-data/{$zone}");
            $response->assertStatus(200);

            $data = $response->json();
            expect($data['zone'])->toBe($zone);

            // Verify zone-specific depth requirements
            foreach ($data['boards'] as $board) {
                // Zone depth should generally match board depth for standard boards
                if (isset($board['board_type']) && $board['board_type'] === 'standard') {
                    expect($board['depth'])->toBeLessThanOrEqual($zone);
                }
            }
        }
    });

    it('validates that API and save endpoints work with different data formats', function () {
        // Test with zone 2 which has different feature types
        $response = $this->get('/api/zone-data/2');
        $response->assertStatus(200);

        $zoneData = $response->json();
        $board = $zoneData['boards'][0];

        // Modify and save
        $modifiedBoard = $board;
        $modifiedBoard['discovery_bonus'] = [
            'yellow_hex_diamond' => 2,
            'blue_x' => 1,
        ];

        $saveResponse = $this->postJson('/game/board-editor/save', [
            'zone' => 2,
            'boardData' => $modifiedBoard,
        ]);

        $saveResponse->assertRedirect()
            ->assertSessionHas('success', 'Board saved successfully');

        // Verify the save worked
        $verifyResponse = $this->get('/api/zone-data/2');
        $verifyData = $verifyResponse->json();

        $savedBoard = null;
        foreach ($verifyData['boards'] as $b) {
            if ($b['id'] === $board['id']) {
                $savedBoard = $b;
                break;
            }
        }

        expect($savedBoard['discovery_bonus'])->toBe([
            'yellow_hex_diamond' => 2,
            'blue_x' => 1,
        ]);

        // Restore original
        $filePath = resource_path('data/ocean-boards-zone-2.json');
        foreach ($verifyData['boards'] as &$b) {
            if ($b['id'] === $board['id']) {
                $b = $board;
                break;
            }
        }
        File::put($filePath, json_encode($verifyData, JSON_PRETTY_PRINT));
    });
});
