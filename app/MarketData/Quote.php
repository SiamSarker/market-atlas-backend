<?php

namespace App\MarketData;

final readonly class Quote
{
    public function __construct(
        public float $price,
        public float $volume,
        public float $vwap,
        public float $open,
        public float $high,
        public float $low,
        public float $previousClose,
        public float $bid,
        public float $ask,
        public float $sharesOnIssue,
    ) {}

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
