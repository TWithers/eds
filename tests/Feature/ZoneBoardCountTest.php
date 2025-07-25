<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

describe('Zone Board Count Verification', function () {
    beforeEach(function () {
        $this->user = User::factory()->create();
        $this->actingAs($this->user);
    });

    it('has correct number of boards per zone', function () {
        $expectedCounts = [
            1 => 8, // Zone 1: 8 boards
            2 => 9, // Zone 2: 9 boards
            3 => 7, // Zone 3: 7 boards
            4 => 6, // Zone 4: 6 boards
            5 => 7, // Zone 5: 7 boards
        ];

        foreach ($expectedCounts as $zone => $expectedCount) {
            $response = $this->get("/api/zone-data/{$zone}");
            $response->assertStatus(200);

            $data = $response->json();
            expect($data['boards'])->toHaveCount($expectedCount);

            // Verify each board has required fields
            foreach ($data['boards'] as $index => $board) {
                expect($board)->toHaveKeys(['id', 'name', 'board_type', 'depth', 'image_path']);
                expect($board['id'])->toBe("zone-{$zone}-board-".($index + 1));
                expect($board['depth'])->toBe($zone);
                expect($board['image_path'])->toBe("/images/ocean-boards/zone-{$zone}/zone-{$zone}-board-".($index + 1).'.jpg');
            }
        }
    });

    it('shows all board names are unique within each zone', function () {
        for ($zone = 1; $zone <= 5; $zone++) {
            $response = $this->get("/api/zone-data/{$zone}");
            $data = $response->json();

            $boardNames = array_column($data['boards'], 'name');
            $uniqueNames = array_unique($boardNames);

            expect(count($boardNames))->toBe(count($uniqueNames));
        }
    });
});
