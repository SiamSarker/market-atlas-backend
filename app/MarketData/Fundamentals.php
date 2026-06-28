<?php

namespace App\MarketData;

final readonly class Fundamentals
{
    public function __construct(
        public float $cash,
        public float $debt,
    ) {}

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
