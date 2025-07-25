<?php

use App\Services\Game\HexCoordinateSystem;

describe('HexCoordinateSystem', function () {
    it('converts between axial and cube coordinates correctly', function () {
        $axial = ['q' => 1, 'r' => 2];
        $cube = HexCoordinateSystem::axialToCube($axial);

        expect($cube)->toBe(['q' => 1, 'r' => 2, 's' => -3]);

        $backToAxial = HexCoordinateSystem::cubeToAxial($cube);
        expect($backToAxial)->toBe($axial);
    });

    it('calculates distance between hexes correctly', function () {
        $hexA = ['q' => 0, 'r' => 0];
        $hexB = ['q' => 1, 'r' => 0];
        $hexC = ['q' => 2, 'r' => 1];

        expect(HexCoordinateSystem::distance($hexA, $hexA))->toBe(0);
        expect(HexCoordinateSystem::distance($hexA, $hexB))->toBe(1);
        expect(HexCoordinateSystem::distance($hexA, $hexC))->toBe(3);
    });

    it('finds all neighbors of a hex', function () {
        $center = ['q' => 0, 'r' => 0];
        $neighbors = HexCoordinateSystem::neighbors($center);

        expect($neighbors)->toHaveCount(6);

        $expectedNeighbors = [
            ['q' => 1, 'r' => 0],   // East
            ['q' => 1, 'r' => -1],  // Northeast
            ['q' => 0, 'r' => -1],  // Northwest
            ['q' => -1, 'r' => 0],  // West
            ['q' => -1, 'r' => 1],  // Southwest
            ['q' => 0, 'r' => 1],   // Southeast
        ];

        foreach ($expectedNeighbors as $expectedNeighbor) {
            expect($neighbors)->toContain($expectedNeighbor);
        }
    });

    it('correctly identifies adjacent hexes', function () {
        $hexA = ['q' => 0, 'r' => 0];
        $hexB = ['q' => 1, 'r' => 0];  // Adjacent
        $hexC = ['q' => 2, 'r' => 0];  // Not adjacent

        expect(HexCoordinateSystem::areAdjacent($hexA, $hexB))->toBe(true);
        expect(HexCoordinateSystem::areAdjacent($hexA, $hexC))->toBe(false);
    });

    it('finds all hexes within a range', function () {
        $center = ['q' => 0, 'r' => 0];

        $range0 = HexCoordinateSystem::hexesInRange($center, 0);
        expect($range0)->toHaveCount(1);
        expect($range0)->toContain($center);

        $range1 = HexCoordinateSystem::hexesInRange($center, 1);
        expect($range1)->toHaveCount(7); // Center + 6 neighbors

        $range2 = HexCoordinateSystem::hexesInRange($center, 2);
        expect($range2)->toHaveCount(19); // Center + 6 neighbors + 12 second ring
    });

    it('finds hexes at exact distance (ring)', function () {
        $center = ['q' => 0, 'r' => 0];

        $ring0 = HexCoordinateSystem::hexRing($center, 0);
        expect($ring0)->toHaveCount(1);
        expect($ring0)->toContain($center);

        $ring1 = HexCoordinateSystem::hexRing($center, 1);
        expect($ring1)->toHaveCount(6);

        $ring2 = HexCoordinateSystem::hexRing($center, 2);
        expect($ring2)->toHaveCount(12);
    });

    it('converts hex coordinates to string and back', function () {
        $hex = ['q' => 3, 'r' => -2];
        $string = HexCoordinateSystem::hexToString($hex);

        expect($string)->toBe('3,-2');

        $backToHex = HexCoordinateSystem::stringToHex($string);
        expect($backToHex)->toBe($hex);
    });

    it('validates hex coordinates', function () {
        expect(HexCoordinateSystem::isValidHex(['q' => 0, 'r' => 0]))->toBe(true);
        expect(HexCoordinateSystem::isValidHex(['q' => -1, 'r' => 2]))->toBe(true);
        expect(HexCoordinateSystem::isValidHex(['q' => 'invalid', 'r' => 0]))->toBe(false);
        expect(HexCoordinateSystem::isValidHex(['q' => 0]))->toBe(false);
        expect(HexCoordinateSystem::isValidHex([]))->toBe(false);
    });

    it('converts hex to pixel coordinates', function () {
        $hex = ['q' => 1, 'r' => 0];
        $size = 10;
        $origin = [100, 100];

        $pixel = HexCoordinateSystem::hexToPixel($hex, $size, $origin);

        expect($pixel['x'])->toBeFloat();
        expect($pixel['y'])->toBeFloat();
        expect($pixel['x'])->toBe(115.0); // 100 + 10 * 3/2 * 1
        expect($pixel['y'])->toBe(108.66025403784439); // 100 + 10 * sqrt(3)/2 * 1
    });

    it('converts pixel to hex coordinates', function () {
        $pixel = ['x' => 115.0, 'y' => 108.66025403784439];
        $size = 10;
        $origin = [100, 100];

        $hex = HexCoordinateSystem::pixelToHex($pixel, $size, $origin);

        expect($hex['q'])->toBe(1);
        expect($hex['r'])->toBe(0);
    });

    it('rounds fractional hex coordinates correctly', function () {
        $fractionalHex = ['q' => 1.2, 'r' => -0.8];
        $rounded = HexCoordinateSystem::roundHex($fractionalHex);

        expect($rounded['q'])->toBe(1);
        expect($rounded['r'])->toBe(-1);
    });

    it('generates valid SVG hexagon path', function () {
        $center = ['x' => 100, 'y' => 100];
        $size = 20;

        $path = HexCoordinateSystem::hexagonPath($center, $size);

        expect($path)->toBeString();
        expect($path)->toStartWith('M ');
        expect($path)->toEndWith(' Z');
        expect(substr_count($path, 'L'))->toBe(5); // 6 points with 5 L commands
    });
});
