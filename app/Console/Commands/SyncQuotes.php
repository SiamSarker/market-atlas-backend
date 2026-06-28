<?php

namespace App\Console\Commands;

use App\Sync\Metric;

class SyncQuotes extends SyncCommand
{
    protected $signature = 'sync:quotes {--ticker=} {--date=} {--force}';
    protected $description = 'Sync price / volume / VWAP / market cap from the market-data provider.';

    protected function metric(): Metric
    {
        return Metric::Quote;
    }
}
