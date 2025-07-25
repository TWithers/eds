<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

describe('Board Editor Frontend Integration', function () {
    beforeEach(function () {
        // Create and authenticate a test user
        $this->user = User::factory()->create();
        $this->actingAs($this->user);

        // Ensure the test directory exists
        if (! File::exists(resource_path('data'))) {
            File::makeDirectory(resource_path('data'), 0755, true);
        }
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

    it('loads the board editor page successfully', function () {
        $response = $this->get('/game/board-editor');

        $response->assertStatus(200);
        $response->assertInertia('Game/BoardEditor');
    });

    it('can access zone data files via public path', function () {
        // Create a test zone file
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

        // Test direct file access
        expect(File::exists($filePath))->toBeTrue();

        $loadedData = json_decode(File::get($filePath), true);
        expect($loadedData['zone'])->toBe(1);
        expect($loadedData['boards'])->toHaveCount(1);
        expect($loadedData['boards'][0]['name'])->toBe('Test Board');
    });

    it('handles missing zone files gracefully', function () {
        $response = $this->postJson('/game/board-editor/save', [
            'zone' => 999,
            'boardData' => ['id' => 'test-board'],
        ]);

        $response->assertStatus(404)
            ->assertJson(['error' => 'Zone file not found']);
    });

    it('can perform a complete save workflow', function () {
        // Create initial zone data
        $zoneData = [
            'zone' => 1,
            'boards' => [
                [
                    'id' => 'workflow-test-board',
                    'name' => 'Original Name',
                    'board_type' => 'standard',
                    'depth' => 1,
                    'discovery_bonus' => [],
                    'arrival_bonus' => [],
                    'features' => [],
                ],
            ],
        ];

        $filePath = resource_path('data/ocean-boards-zone-1.json');
        File::put($filePath, json_encode($zoneData, JSON_PRETTY_PRINT));

        // Simulate frontend bonus format conversion and save
        $updatedBoardData = [
            'id' => 'workflow-test-board',
            'name' => 'Updated Name',
            'board_type' => 'special',
            'depth' => 3,
            'discovery_bonus' => [
                'reputation' => 2,
                'inspiration' => 1,
            ],
            'arrival_bonus' => [
                'research' => 3,
                'coordination' => 1,
            ],
            'features' => [
                [
                    'type' => 'journal_site',
                    'position' => 1,
                    'field_symbol' => 'YELLOW_HEX_DIAMOND',
                    'coordinates' => ['x' => 150, 'y' => 200],
                ],
            ],
        ];

        // Save the data
        $response = $this->postJson('/game/board-editor/save', [
            'zone' => 1,
            'boardData' => $updatedBoardData,
        ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        // Verify the save worked correctly
        $savedData = json_decode(File::get($filePath), true);

        expect($savedData['boards'][0]['name'])->toBe('Updated Name');
        expect($savedData['boards'][0]['board_type'])->toBe('special');
        expect($savedData['boards'][0]['depth'])->toBe(3);

        // Verify bonuses are saved as objects
        expect($savedData['boards'][0]['discovery_bonus'])->toBe([
            'reputation' => 2,
            'inspiration' => 1,
        ]);

        expect($savedData['boards'][0]['arrival_bonus'])->toBe([
            'research' => 3,
            'coordination' => 1,
        ]);

        // Verify features were saved
        expect($savedData['boards'][0]['features'])->toHaveCount(1);
        expect($savedData['boards'][0]['features'][0]['coordinates']['x'])->toBe(150);
    });
});
