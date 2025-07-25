<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

describe('Board Editor Save Functionality', function () {
    beforeEach(function () {
        // Ensure the test directory exists
        if (! File::exists(resource_path('data'))) {
            File::makeDirectory(resource_path('data'), 0755, true);
        }

        // Create and authenticate a test user
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    });

    afterEach(function () {
        // Clean up test files
        for ($zone = 1; $zone <= 5; $zone++) {
            $testFile = resource_path("data/ocean-boards-zone-{$zone}.json");
            if (File::exists($testFile)) {
                File::delete($testFile);
            }
        }
    });

    it('can save board data to JSON file successfully', function () {
        // Create test zone data file
        $zoneData = [
            'zone' => 1,
            'boards' => [
                [
                    'id' => 'test-board-1',
                    'name' => 'Test Board',
                    'board_type' => 'standard',
                    'depth' => 2,
                    'discovery_bonus' => ['reputation' => 1],
                    'arrival_bonus' => ['research' => 2],
                    'features' => [],
                ],
            ],
        ];

        $filePath = resource_path('data/ocean-boards-zone-1.json');
        File::put($filePath, json_encode($zoneData, JSON_PRETTY_PRINT));

        // Prepare updated board data
        $updatedBoardData = [
            'id' => 'test-board-1',
            'name' => 'Updated Test Board',
            'board_type' => 'special',
            'depth' => 3,
            'discovery_bonus' => ['reputation' => 2, 'inspiration' => 1],
            'arrival_bonus' => ['research' => 3, 'coordination' => 1],
            'features' => [
                [
                    'type' => 'journal_site',
                    'position' => 1,
                    'field_symbol' => 'YELLOW_HEX_DIAMOND',
                    'coordinates' => ['x' => 100, 'y' => 150],
                ],
            ],
        ];

        // Make POST request to save endpoint
        $response = $this->postJson('/game/board-editor/save', [
            'zone' => 1,
            'boardData' => $updatedBoardData,
        ]);

        // Assert successful response
        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        // Verify file was updated correctly
        expect(File::exists($filePath))->toBeTrue();

        $savedData = json_decode(File::get($filePath), true);
        expect($savedData['boards'][0]['name'])->toBe('Updated Test Board');
        expect($savedData['boards'][0]['board_type'])->toBe('special');
        expect($savedData['boards'][0]['depth'])->toBe(3);
        expect($savedData['boards'][0]['discovery_bonus'])->toBe(['reputation' => 2, 'inspiration' => 1]);
        expect($savedData['boards'][0]['arrival_bonus'])->toBe(['research' => 3, 'coordination' => 1]);
        expect($savedData['boards'][0]['features'])->toHaveCount(1);
        expect($savedData['boards'][0]['features'][0]['type'])->toBe('journal_site');
    });

    it('returns 404 when zone file does not exist', function () {
        $response = $this->postJson('/game/board-editor/save', [
            'zone' => 99,
            'boardData' => ['id' => 'test-board'],
        ]);

        $response->assertStatus(404)
            ->assertJson(['error' => 'Zone file not found']);
    });

    it('handles bonus array to object conversion correctly', function () {
        // Create test zone data file
        $zoneData = [
            'zone' => 2,
            'boards' => [
                [
                    'id' => 'bonus-test-board',
                    'name' => 'Bonus Test Board',
                    'board_type' => 'standard',
                    'depth' => 1,
                    'discovery_bonus' => [],
                    'arrival_bonus' => [],
                    'features' => [],
                ],
            ],
        ];

        $filePath = resource_path('data/ocean-boards-zone-2.json');
        File::put($filePath, json_encode($zoneData, JSON_PRETTY_PRINT));

        // Test data with bonus objects (as they would be sent from frontend)
        $updatedBoardData = [
            'id' => 'bonus-test-board',
            'name' => 'Bonus Test Board',
            'discovery_bonus' => [
                'reputation' => 2,
                'inspiration' => 1,
                'yellow_hex_diamond' => 3,
            ],
            'arrival_bonus' => [
                'research' => 1,
                'coordination' => 2,
                'dive_tokens' => 2,
            ],
        ];

        $response = $this->postJson('/game/board-editor/save', [
            'zone' => 2,
            'boardData' => $updatedBoardData,
        ]);

        $response->assertStatus(200);

        $savedData = json_decode(File::get($filePath), true);

        // Verify bonuses are saved as objects
        expect($savedData['boards'][0]['discovery_bonus'])->toBe([
            'reputation' => 2,
            'inspiration' => 1,
            'yellow_hex_diamond' => 3,
        ]);

        expect($savedData['boards'][0]['arrival_bonus'])->toBe([
            'research' => 1,
            'coordination' => 2,
            'dive_tokens' => 2,
        ]);
    });

    it('can update complex feature coordinates', function () {
        // Create test zone data with complex features
        $zoneData = [
            'zone' => 3,
            'boards' => [
                [
                    'id' => 'coordinate-test-board',
                    'name' => 'Coordinate Test Board',
                    'board_type' => 'standard',
                    'depth' => 2,
                    'discovery_bonus' => [],
                    'arrival_bonus' => [],
                    'features' => [
                        [
                            'type' => 'sonar_track',
                            'position' => 1,
                            'spaces' => 3,
                            'coordinates' => [
                                ['x' => null, 'y' => null, 'space' => 1],
                                ['x' => null, 'y' => null, 'space' => 2],
                                ['x' => null, 'y' => null, 'space' => 3],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $filePath = resource_path('data/ocean-boards-zone-3.json');
        File::put($filePath, json_encode($zoneData, JSON_PRETTY_PRINT));

        // Update with actual coordinates
        $updatedBoardData = [
            'id' => 'coordinate-test-board',
            'features' => [
                [
                    'type' => 'sonar_track',
                    'position' => 1,
                    'spaces' => 3,
                    'coordinates' => [
                        ['x' => 120, 'y' => 180, 'space' => 1],
                        ['x' => 220, 'y' => 180, 'space' => 2],
                        ['x' => 320, 'y' => 180, 'space' => 3],
                    ],
                ],
            ],
        ];

        $response = $this->postJson('/game/board-editor/save', [
            'zone' => 3,
            'boardData' => $updatedBoardData,
        ]);

        $response->assertStatus(200);

        $savedData = json_decode(File::get($filePath), true);
        $savedFeature = $savedData['boards'][0]['features'][0];

        expect($savedFeature['coordinates'])->toHaveCount(3);
        expect($savedFeature['coordinates'][0]['x'])->toBe(120);
        expect($savedFeature['coordinates'][1]['x'])->toBe(220);
        expect($savedFeature['coordinates'][2]['x'])->toBe(320);
    });

    it('validates required request data', function () {
        // Test missing zone parameter
        $response = $this->postJson('/game/board-editor/save', [
            'boardData' => ['id' => 'test'],
        ]);

        // The route will attempt to find a file for zone null, which returns 404
        $response->assertStatus(404);
    });

    it('preserves other boards in the zone file when updating one board', function () {
        // Create test zone data with multiple boards
        $zoneData = [
            'zone' => 4,
            'boards' => [
                [
                    'id' => 'board-1',
                    'name' => 'First Board',
                    'board_type' => 'standard',
                    'depth' => 1,
                ],
                [
                    'id' => 'board-2',
                    'name' => 'Second Board',
                    'board_type' => 'special',
                    'depth' => 2,
                ],
            ],
        ];

        $filePath = resource_path('data/ocean-boards-zone-4.json');
        File::put($filePath, json_encode($zoneData, JSON_PRETTY_PRINT));

        // Update only the first board
        $updatedBoardData = [
            'id' => 'board-1',
            'name' => 'Updated First Board',
            'board_type' => 'special',
            'depth' => 3,
        ];

        $response = $this->postJson('/game/board-editor/save', [
            'zone' => 4,
            'boardData' => $updatedBoardData,
        ]);

        $response->assertStatus(200);

        $savedData = json_decode(File::get($filePath), true);

        // Verify first board was updated
        expect($savedData['boards'][0]['name'])->toBe('Updated First Board');
        expect($savedData['boards'][0]['board_type'])->toBe('special');
        expect($savedData['boards'][0]['depth'])->toBe(3);

        // Verify second board was preserved
        expect($savedData['boards'][1]['name'])->toBe('Second Board');
        expect($savedData['boards'][1]['board_type'])->toBe('special');
        expect($savedData['boards'][1]['depth'])->toBe(2);
    });
});
