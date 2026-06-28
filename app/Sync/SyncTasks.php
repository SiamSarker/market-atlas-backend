<?php

namespace App\Sync;

use App\MarketData\MarketDataProvider;
use App\Models\Company;
use App\Models\VolumeSample;
use Closure;

/**
 * Metric-specific work, expressed as task closures the SyncEngine runs.
 * Each returns: ['type', 'request', 'response', 'apply'].
 * Kept separate so both the scheduled commands and the history backfill reuse them.
 */
class SyncTasks
{
    public static function for(Metric $metric, Company $company): Closure
    {
        return match ($metric) {
            Metric::Quote => self::quote($company),
            Metric::CashDebt => self::cashDebt($company),
            Metric::Performance => self::performance($company),
            Metric::Rvol => self::rvol($company),
        };
    }

    private static function quote(Company $company): Closure
    {
        return function (MarketDataProvider $p, string $date) use ($company) {
            $q = $p->quote($company->ticker, $date);
            $marketCap = $q->price * $q->sharesOnIssue;

            return [
                'type' => "{$p->name()}:quote:{$company->ticker}",
                'request' => ['ticker' => $company->ticker, 'business_date' => $date],
                'response' => $q->toArray(),
                'apply' => function () use ($company, $q, $marketCap, $date) {
                    $company->update([
                        'price' => $q->price,
                        'volume' => $q->volume,
                        'vwap' => $q->vwap,
                        'shares_on_issue' => $q->sharesOnIssue,
                        'market_cap' => $marketCap,
                        'quoted_at' => now(),
                    ]);
                    // Maintain the rolling baseline that RVol is computed against.
                    VolumeSample::updateOrCreate(
                        ['company_id' => $company->id, 'sample_date' => $date],
                        ['volume' => $q->volume],
                    );
                },
            ];
        };
    }

    private static function cashDebt(Company $company): Closure
    {
        return function (MarketDataProvider $p, string $date) use ($company) {
            $f = $p->fundamentals($company->ticker, $date);

            return [
                'type' => "{$p->name()}:cash_debt:{$company->ticker}",
                'request' => ['ticker' => $company->ticker, 'business_date' => $date],
                'response' => $f->toArray(),
                'apply' => function () use ($company, $f) {
                    $marketCap = $company->market_cap ?: ($company->price * $company->shares_on_issue);
                    $netCash = $f->cash - $f->debt;
                    $company->update([
                        'cash' => $f->cash,
                        'debt' => $f->debt,
                        'enterprise_value' => $marketCap + $f->debt - $f->cash,
                        'net_cash' => $netCash,
                        'net_cash_pct' => $marketCap > 0 ? round($netCash / $marketCap * 100, 2) : 0,
                    ]);
                },
            ];
        };
    }

    private static function performance(Company $company): Closure
    {
        return function (MarketDataProvider $p, string $date) use ($company) {
            $perf = $p->performance($company->ticker, $date);

            return [
                'type' => "{$p->name()}:performance:{$company->ticker}",
                'request' => ['ticker' => $company->ticker, 'business_date' => $date],
                'response' => $perf->toArray(),
                'apply' => fn () => $company->update([
                    'day_pct' => $perf->dayPct,
                    'week_pct' => $perf->weekPct,
                    'month_pct' => $perf->monthPct,
                    'year_pct' => $perf->yearPct,
                    'ytd_pct' => $perf->ytdPct,
                ]),
            ];
        };
    }

    /**
     * RVol is DERIVED from stored volume history, not the provider — it needs the
     * rolling baseline the quote feed maintains. (Provider arg is unused here.)
     */
    private static function rvol(Company $company): Closure
    {
        return function (MarketDataProvider $p, string $date) use ($company) {
            $samples = VolumeSample::where('company_id', $company->id)
                ->orderByDesc('sample_date')
                ->limit(63) // ~3 trading months
                ->pluck('volume');

            $avgDaily = $samples->count() ? (float) $samples->avg() : 0.0;
            $todayVol = (float) $company->volume;
            $weekVol = (float) $samples->take(5)->sum();
            $weeklyBaseline = $avgDaily * 5;

            $intradayRvol = $avgDaily > 0 ? round($todayVol / $avgDaily, 3) : 0.0;
            $weeklyRvol = $weeklyBaseline > 0 ? round($weekVol / $weeklyBaseline, 3) : 0.0;

            return [
                'type' => "rvol:{$company->ticker}",
                'request' => ['ticker' => $company->ticker, 'sample_count' => $samples->count()],
                'response' => [
                    'avg_daily_volume' => round($avgDaily, 0),
                    'intraday_rvol' => $intradayRvol,
                    'weekly_rvol' => $weeklyRvol,
                ],
                'apply' => fn () => $company->update([
                    'avg_volume' => round($avgDaily, 0),
                    'intraday_rvol' => $intradayRvol,
                    'weekly_rvol' => $weeklyRvol,
                ]),
            ];
        };
    }
}
