<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

describe('Zone Data API', function () {
    beforeEach(function () {
        // Create and authenticate a test user
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    });

    it('can fetch zone data for all valid zones', function () {
        for ($zone = 1; $zone <= 5; $zone++) {
            $response = $this->get("/api/zone-data/{$zone}");

            $response->assertStatus(200);
            $response->assertJsonStructure([
                'zone',
                'boards' => [
                    '*' => [
                        'id',
                        'name',
                        'board_type',
                        'depth',
                        'image_path',
                        'discovery_bonus',
                        'arrival_bonus',
                        'features',
                    ],
                ],
            ]);

            $data = $response->json();
            expect($data['zone'])->toBe($zone);
            expect($data['boards'])->toBeArray();
        }
    });

    it('returns 400 for invalid zone numbers', function () {
        $invalidZones = [0, 6, -1, 999];

        foreach ($invalidZones as $zone) {
            $response = $this->get("/api/zone-data/{$zone}");
            $response->assertStatus(400);
            $response->assertJson(['error' => 'Invalid zone']);
        }
    });

    it('returns 400 for non-numeric zone parameters', function () {
        $nonNumericZones = ['abc', 'zone1'];

        foreach ($nonNumericZones as $zone) {
            $response = $this->get("/api/zone-data/{$zone}");
            // Our validation catches non-numeric values and returns 400
            $response->assertStatus(400);
            $response->assertJson(['error' => 'Invalid zone']);
        }
    });

    it('returns 404 for non-existent zone files', function () {
        // Temporarily rename a zone file to test 404
        $originalPath = resource_path('data/ocean-boards-zone-1.json');
        $tempPath = resource_path('data/ocean-boards-zone-1.json.bak');

        if (File::exists($originalPath)) {
            File::move($originalPath, $tempPath);
        }

        $response = $this->get('/api/zone-data/1');
        $response->assertStatus(404);
        $response->assertJson(['error' => 'Zone file not found']);

        // Restore the file
        if (File::exists($tempPath)) {
            File::move($tempPath, $originalPath);
        }
    });

    it('handles corrupted JSON files gracefully', function () {
        // Create a corrupted JSON file
        $corruptedPath = resource_path('data/ocean-boards-zone-1.json.corrupted');
        File::put($corruptedPath, '{ invalid json content');

        // Temporarily replace the good file with corrupted one
        $originalPath = resource_path('data/ocean-boards-zone-1.json');
        $backupPath = resource_path('data/ocean-boards-zone-1.json.backup');

        if (File::exists($originalPath)) {
            File::move($originalPath, $backupPath);
        }
        File::move($corruptedPath, $originalPath);

        $response = $this->get('/api/zone-data/1');
        $response->assertStatus(500);
        $response->assertJson(['error' => 'Invalid JSON data']);

        // Restore the good file
        File::move($originalPath, $corruptedPath);
        if (File::exists($backupPath)) {
            File::move($backupPath, $originalPath);
        }

        // Clean up
        if (File::exists($corruptedPath)) {
            File::delete($corruptedPath);
        }
    });

    it('returns correct data structure for zone with multiple boards', function () {
        $response = $this->get('/api/zone-data/1');

        $response->assertStatus(200);
        $data = $response->json();

        expect($data['zone'])->toBe(1);
        expect($data['boards'])->toBeArray();
        expect(count($data['boards']))->toBeGreaterThan(0);

        // Check first board structure
        $firstBoard = $data['boards'][0];
        expect($firstBoard)->toHaveKeys([
            'id', 'name', 'board_type', 'depth',
            'image_path', 'discovery_bonus', 'arrival_bonus', 'features',
        ]);

        expect($firstBoard['depth'])->toBe(1);
        expect($firstBoard['features'])->toBeArray();
    });

    it('works with board editor frontend integration', function () {
        // Simulate how the frontend will use this endpoint
        $response = $this->get('/api/zone-data/2');

        $response->assertStatus(200);
        $data = $response->json();

        // Verify we can access board data as frontend expects
        expect($data['boards'])->toBeArray();

        if (count($data['boards']) > 0) {
            $board = $data['boards'][0];
            expect($board['id'])->toBeString();
            expect($board['features'])->toBeArray();

            // Check discovery and arrival bonuses can be processed
            expect($board['discovery_bonus'])->toBeArray();
            expect($board['arrival_bonus'])->toBeArray();
        }
    });
});
