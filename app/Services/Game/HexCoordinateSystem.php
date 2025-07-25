<?php

namespace App\Services\Game;

/**
 * Hexagonal Coordinate System Utilities
 *
 * Provides utilities for working with hexagonal grids using axial and cube coordinates.
 * Based on the algorithms from https://www.redblobgames.com/grids/hexagons/
 */
class HexCoordinateSystem
{
    /**
     * Convert axial coordinates to cube coordinates
     */
    public static function axialToCube(array $axial): array
    {
        $q = $axial['q'];
        $r = $axial['r'];
        $s = -$q - $r;

        return ['q' => $q, 'r' => $r, 's' => $s];
    }

    /**
     * Convert cube coordinates to axial coordinates
     */
    public static function cubeToAxial(array $cube): array
    {
        return ['q' => $cube['q'], 'r' => $cube['r']];
    }

    /**
     * Calculate distance between two hexes (axial coordinates)
     */
    public static function distance(array $hexA, array $hexB): int
    {
        $cubeA = self::axialToCube($hexA);
        $cubeB = self::axialToCube($hexB);

        return (
            abs($cubeA['q'] - $cubeB['q']) +
            abs($cubeA['r'] - $cubeB['r']) +
            abs($cubeA['s'] - $cubeB['s'])
        ) / 2;
    }

    /**
     * Get all neighbors of a hex (axial coordinates)
     */
    public static function neighbors(array $hex): array
    {
        $directions = [
            ['q' => 1, 'r' => 0],   // East
            ['q' => 1, 'r' => -1],  // Northeast
            ['q' => 0, 'r' => -1],  // Northwest
            ['q' => -1, 'r' => 0],  // West
            ['q' => -1, 'r' => 1],  // Southwest
            ['q' => 0, 'r' => 1],   // Southeast
        ];

        $neighbors = [];
        foreach ($directions as $direction) {
            $neighbors[] = [
                'q' => $hex['q'] + $direction['q'],
                'r' => $hex['r'] + $direction['r'],
            ];
        }

        return $neighbors;
    }

    /**
     * Check if two hexes are adjacent (neighbors)
     */
    public static function areAdjacent(array $hexA, array $hexB): bool
    {
        return self::distance($hexA, $hexB) === 1;
    }

    /**
     * Get all hexes within a given range of a center hex
     */
    public static function hexesInRange(array $center, int $range): array
    {
        $results = [];

        for ($q = -$range; $q <= $range; $q++) {
            $minR = max(-$range, -$q - $range);
            $maxR = min($range, -$q + $range);

            for ($r = $minR; $r <= $maxR; $r++) {
                $results[] = [
                    'q' => $center['q'] + $q,
                    'r' => $center['r'] + $r,
                ];
            }
        }

        return $results;
    }

    /**
     * Get all hexes at exactly a given distance from center (ring)
     */
    public static function hexRing(array $center, int $radius): array
    {
        if ($radius === 0) {
            return [$center];
        }

        $results = [];
        $directions = [
            ['q' => 1, 'r' => 0],   // East
            ['q' => 1, 'r' => -1],  // Northeast
            ['q' => 0, 'r' => -1],  // Northwest
            ['q' => -1, 'r' => 0],  // West
            ['q' => -1, 'r' => 1],  // Southwest
            ['q' => 0, 'r' => 1],   // Southeast
        ];

        // Start at the hex that's $radius steps in the first direction
        $current = [
            'q' => $center['q'] + $directions[4]['q'] * $radius,
            'r' => $center['r'] + $directions[4]['r'] * $radius,
        ];

        // Walk around the ring
        for ($i = 0; $i < 6; $i++) {
            for ($j = 0; $j < $radius; $j++) {
                $results[] = $current;
                $current = [
                    'q' => $current['q'] + $directions[$i]['q'],
                    'r' => $current['r'] + $directions[$i]['r'],
                ];
            }
        }

        return $results;
    }

    /**
     * Convert hex coordinates to a string representation for storage
     */
    public static function hexToString(array $hex): string
    {
        return "{$hex['q']},{$hex['r']}";
    }

    /**
     * Convert string representation back to hex coordinates
     */
    public static function stringToHex(string $hexString): array
    {
        $parts = explode(',', $hexString);

        return [
            'q' => (int) $parts[0],
            'r' => (int) $parts[1],
        ];
    }

    /**
     * Check if a hex is valid (coordinates are integers)
     */
    public static function isValidHex(array $hex): bool
    {
        return isset($hex['q']) && isset($hex['r']) &&
               is_int($hex['q']) && is_int($hex['r']);
    }

    /**
     * Convert hex coordinates to pixel coordinates for rendering
     *
     * @param  array  $hex  Axial coordinates
     * @param  float  $size  Hex size (distance from center to vertex)
     * @param  array  $origin  Origin point in pixels [x, y]
     * @return array Pixel coordinates [x, y]
     */
    public static function hexToPixel(array $hex, float $size, array $origin = [0, 0]): array
    {
        $x = $size * (3.0 / 2.0 * $hex['q']);
        $y = $size * (sqrt(3.0) / 2.0 * $hex['q'] + sqrt(3.0) * $hex['r']);

        return [
            'x' => $x + $origin[0],
            'y' => $y + $origin[1],
        ];
    }

    /**
     * Convert pixel coordinates to hex coordinates
     *
     * @param  array  $pixel  Pixel coordinates [x, y]
     * @param  float  $size  Hex size (distance from center to vertex)
     * @param  array  $origin  Origin point in pixels [x, y]
     * @return array Axial coordinates (rounded to nearest hex)
     */
    public static function pixelToHex(array $pixel, float $size, array $origin = [0, 0]): array
    {
        $x = $pixel['x'] - $origin[0];
        $y = $pixel['y'] - $origin[1];

        $q = (2.0 / 3.0 * $x) / $size;
        $r = (-1.0 / 3.0 * $x + sqrt(3.0) / 3.0 * $y) / $size;

        return self::roundHex(['q' => $q, 'r' => $r]);
    }

    /**
     * Round fractional hex coordinates to the nearest hex
     */
    public static function roundHex(array $hex): array
    {
        $cube = self::axialToCube($hex);

        $rq = round($cube['q']);
        $rr = round($cube['r']);
        $rs = round($cube['s']);

        $qDiff = abs($rq - $cube['q']);
        $rDiff = abs($rr - $cube['r']);
        $sDiff = abs($rs - $cube['s']);

        if ($qDiff > $rDiff && $qDiff > $sDiff) {
            $rq = -$rr - $rs;
        } elseif ($rDiff > $sDiff) {
            $rr = -$rq - $rs;
        } else {
            $rs = -$rq - $rr;
        }

        return self::cubeToAxial(['q' => $rq, 'r' => $rr, 's' => $rs]);
    }

    /**
     * Generate SVG path for a hexagon centered at given pixel coordinates
     */
    public static function hexagonPath(array $center, float $size): string
    {
        $points = [];

        for ($i = 0; $i < 6; $i++) {
            $angle = M_PI / 3.0 * $i;
            $x = $center['x'] + $size * cos($angle);
            $y = $center['y'] + $size * sin($angle);
            $points[] = "$x,$y";
        }

        return 'M '.implode(' L ', $points).' Z';
    }
}
