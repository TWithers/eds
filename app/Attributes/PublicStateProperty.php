<?php

namespace App\Attributes;

#[\Attribute(\Attribute::TARGET_PROPERTY)]
class PublicStateProperty
{
    public function __construct(
        public ?string $transformUsing = null,
    ) {}
}
