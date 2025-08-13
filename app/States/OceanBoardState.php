<?php

namespace App\States;

use App\Attributes\PublicStateProperty;
use App\States\Traits\HasPublicProperties;
use Thunk\Verbs\State;

class OceanBoardState extends State
{
    use HasPublicProperties;

    #[PublicStateProperty]
    public array $features = [];

    #[PublicStateProperty(transformUsing: 'getDiveTokenStacks')]
    public array $dive_token_stacks = [];

    protected function getDiveTokenStacks(): array
    {
        // fill existing stacks with null values instead of ids
        $stacks = [];
        foreach ($this->dive_token_stacks as $stack) {
            $stacks[] = array_map(function ($token) {
                return null; // Ensure we return null if 'id' is not set
            }, $stack);
        }

        return $stacks;
    }
}
