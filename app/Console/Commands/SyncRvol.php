<?php

namespace App\Console\Commands;

use App\Sync\Metric;

class SyncRvol extends SyncCommand
{
    protected $signature = 'sync:rvol {--ticker=} {--date=} {--force}';
    protected $description = 'Derive intraday & weekly relative volume from the rolling volume baseline.';

    protected function metric(): Metric
    {
        return Metric::Rvol;
    }
}
