<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

describe('Board Editor with Real Data', function () {
    beforeEach(function () {
        // Create and authenticate a test user
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    });

    it('can load and save real zone data successfully', function () {
        // Verify the zone file exists
        $filePath = resource_path('data/ocean-boards-zone-1.json');
        expect(File::exists($filePath))->toBeTrue();

        // Load the existing data
        $originalData = json_decode(File::get($filePath), true);
        expect($originalData)->toHaveKey('zone');
        expect($originalData['zone'])->toBe(1);
        expect($originalData)->toHaveKey('boards');

        // Get the first board for testing
        $originalBoard = $originalData['boards'][0];
        expect($originalBoard)->toHaveKey('id');

        // Create updated board data with bonus modifications
        $updatedBoardData = $originalBoard;
        $updatedBoardData['discovery_bonus'] = [
            'reputation' => 2,
            'inspiration' => 1,
            'research' => 1,
        ];
        $updatedBoardData['arrival_bonus'] = [
            'coordination' => 2,
            'dive_tokens' => 1,
        ];

        // Update feature coordinates
        if (isset($updatedBoardData['features'][0])) {
            $updatedBoardData['features'][0]['coordinates'] = [
                'x' => 150,
                'y' => 200,
            ];
        }

        // Save the updated data
        $response = $this->postJson('/game/board-editor/save', [
            'zone' => 1,
            'boardData' => $updatedBoardData,
        ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        // Verify the changes were saved
        $savedData = json_decode(File::get($filePath), true);
        $savedBoard = null;
        foreach ($savedData['boards'] as $board) {
            if ($board['id'] === $originalBoard['id']) {
                $savedBoard = $board;
                break;
            }
        }

        expect($savedBoard)->not->toBeNull();
        expect($savedBoard['discovery_bonus'])->toBe([
            'reputation' => 2,
            'inspiration' => 1,
            'research' => 1,
        ]);
        expect($savedBoard['arrival_bonus'])->toBe([
            'coordination' => 2,
            'dive_tokens' => 1,
        ]);

        if (isset($savedBoard['features'][0])) {
            expect($savedBoard['features'][0]['coordinates']['x'])->toBe(150);
            expect($savedBoard['features'][0]['coordinates']['y'])->toBe(200);
        }

        // Restore original data for other tests
        File::put($filePath, json_encode($originalData, JSON_PRETTY_PRINT));
    });

    it('can handle boards with array coordinates', function () {
        $filePath = resource_path('data/ocean-boards-zone-1.json');
        $originalData = json_decode(File::get($filePath), true);

        // Find a board with sonar track (array coordinates)
        $boardWithSonar = null;
        foreach ($originalData['boards'] as $board) {
            foreach ($board['features'] as $feature) {
                if ($feature['type'] === 'sonar_track') {
                    $boardWithSonar = $board;
                    break 2;
                }
            }
        }

        expect($boardWithSonar)->not->toBeNull();

        // Update the sonar track coordinates
        $updatedBoard = $boardWithSonar;
        foreach ($updatedBoard['features'] as &$feature) {
            if ($feature['type'] === 'sonar_track' && is_array($feature['coordinates'])) {
                $feature['coordinates'][0]['x'] = 100;
                $feature['coordinates'][0]['y'] = 150;
                $feature['coordinates'][1]['x'] = 200;
                $feature['coordinates'][1]['y'] = 150;
                $feature['coordinates'][2]['x'] = 300;
                $feature['coordinates'][2]['y'] = 150;
                break;
            }
        }

        $response = $this->postJson('/game/board-editor/save', [
            'zone' => 1,
            'boardData' => $updatedBoard,
        ]);

        $response->assertStatus(200);

        // Verify coordinates were saved
        $savedData = json_decode(File::get($filePath), true);
        $savedBoard = null;
        foreach ($savedData['boards'] as $board) {
            if ($board['id'] === $boardWithSonar['id']) {
                $savedBoard = $board;
                break;
            }
        }

        $sonarFeature = null;
        foreach ($savedBoard['features'] as $feature) {
            if ($feature['type'] === 'sonar_track') {
                $sonarFeature = $feature;
                break;
            }
        }

        expect($sonarFeature['coordinates'][0]['x'])->toBe(100);
        expect($sonarFeature['coordinates'][1]['x'])->toBe(200);
        expect($sonarFeature['coordinates'][2]['x'])->toBe(300);

        // Restore original data
        File::put($filePath, json_encode($originalData, JSON_PRETTY_PRINT));
    });
});
