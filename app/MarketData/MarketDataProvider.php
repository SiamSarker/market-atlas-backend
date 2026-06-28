<?php

namespace App\MarketData;

/**
 * The seam that decouples the sync engine from any data source.
 * The default impl is SyntheticMarketDataProvider (no network, deterministic).
 * A real adapter (e.g. a vendor HTTP API) could be dropped in without touching
 * the sync engine.
 */
interface MarketDataProvider
{
    public function name(): string;

    public function quote(string $ticker, string $businessDate): Quote;

    public function fundamentals(string $ticker, string $businessDate): Fundamentals;

    public function performance(string $ticker, string $businessDate): Performance;
}
