<?php

namespace App\MarketData;

/**
 * Deterministic synthetic feed — no network, no API keys, no rate limits.
 *
 * Values are seeded from (ticker [, date]) so they are STABLE: the same ticker on
 * the same business date always yields identical numbers. That determinism is what
 * lets the sync engine prove idempotency — re-running a sync produces the same data.
 *
 * Per-ticker "base" characteristics (base price, share count, average volume) are
 * seeded from the ticker alone; daily movement is seeded from ticker + date.
 */
class SyntheticMarketDataProvider implements MarketDataProvider
{
    public function name(): string
    {
        return 'synthetic';
    }

    public function quote(string $ticker, string $businessDate): Quote
    {
        $base = $this->basePrice($ticker);
        $soi = $this->sharesOnIssue($ticker);
        $avgVol = $this->avgVolume($ticker);

        // Daily movement, deterministic per (ticker, date).
        $factor = 0.85 + $this->draw($ticker, 'quote', $businessDate, 0) * 0.30; // 0.85–1.15
        $price = round($base * $factor, 4);
        $prevClose = round($base * (0.85 + $this->draw($ticker, 'quote', $businessDate, 1) * 0.30), 4);

        $volume = round($avgVol * (0.5 + $this->draw($ticker, 'quote', $businessDate, 2) * 1.5), 0);
        $intradaySpread = $price * 0.02;

        return new Quote(
            price: $price,
            volume: $volume,
            vwap: round($price * (0.99 + $this->draw($ticker, 'quote', $businessDate, 3) * 0.02), 4),
            open: $prevClose,
            high: round($price + $intradaySpread * $this->draw($ticker, 'quote', $businessDate, 4), 4),
            low: round($price - $intradaySpread * $this->draw($ticker, 'quote', $businessDate, 5), 4),
            previousClose: $prevClose,
            bid: round($price - $intradaySpread * 0.25, 4),
            ask: round($price + $intradaySpread * 0.25, 4),
            sharesOnIssue: $soi,
        );
    }

    public function fundamentals(string $ticker, string $businessDate): Fundamentals
    {
        $cap = $this->basePrice($ticker) * $this->sharesOnIssue($ticker);

        return new Fundamentals(
            cash: round($cap * (0.02 + $this->draw($ticker, 'cash_debt', $businessDate, 0) * 0.20), 2),
            debt: round($cap * ($this->draw($ticker, 'cash_debt', $businessDate, 1) * 0.15), 2),
        );
    }

    public function performance(string $ticker, string $businessDate): Performance
    {
        return new Performance(
            dayPct: $this->pct($ticker, $businessDate, 0, 6),
            weekPct: $this->pct($ticker, $businessDate, 1, 12),
            monthPct: $this->pct($ticker, $businessDate, 2, 25),
            yearPct: $this->pct($ticker, $businessDate, 3, 80),
            ytdPct: $this->pct($ticker, $businessDate, 4, 60),
            weeklyVolume: round($this->avgVolume($ticker) * 5 * (0.6 + $this->draw($ticker, 'performance', $businessDate, 5) * 1.2), 0),
        );
    }

    // --- deterministic helpers -------------------------------------------------

    /** Stable base price per ticker, ~ $1–$120. */
    private function basePrice(string $ticker): float
    {
        return round(1 + $this->draw($ticker, 'base', '', 0) * 119, 4);
    }

    /** Stable shares on issue per ticker, ~ 10M–500M. */
    private function sharesOnIssue(string $ticker): float
    {
        return round(10_000_000 + $this->draw($ticker, 'base', '', 1) * 490_000_000, 0);
    }

    /** Stable average daily volume per ticker, ~ 100k–5M. */
    private function avgVolume(string $ticker): float
    {
        return round(100_000 + $this->draw($ticker, 'base', '', 2) * 4_900_000, 0);
    }

    /** A signed percentage in roughly [-range, +range]. */
    private function pct(string $ticker, string $date, int $n, float $range): float
    {
        return round(($this->draw($ticker, 'performance', $date, $n) - 0.5) * 2 * $range, 2);
    }

    /**
     * Deterministic pseudo-random float in [0,1) for a given coordinate.
     * Seeding the Mersenne Twister per call makes results reproducible across runs.
     */
    private function draw(string $ticker, string $kind, string $date, int $n): float
    {
        $seed = crc32("{$ticker}|{$kind}|{$date}|{$n}");
        mt_srand($seed);
        $value = mt_rand() / mt_getrandmax();
        mt_srand(); // restore non-deterministic global state
        return $value;
    }
}
