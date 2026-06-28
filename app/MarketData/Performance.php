<?php

namespace App\MarketData;

final readonly class Performance
{
    public function __construct(
        public float $dayPct,
        public float $weekPct,
        public float $monthPct,
        public float $yearPct,
        public float $ytdPct,
        public float $weeklyVolume,
    ) {}

    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
