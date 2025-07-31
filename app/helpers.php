<?php

if (! function_exists('letterToNumber')) {
    function letterToNumber(string $letter): int
    {
        $letter = strtoupper($letter);
        if (strlen($letter) !== 1 || ! ctype_alpha($letter)) {
            throw new InvalidArgumentException('Input must be a single letter.');
        }

        return ord($letter) - ord('A') + 1;
    }
}
