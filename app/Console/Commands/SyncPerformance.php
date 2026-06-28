<?php

namespace App\Console\Commands;

use App\Sync\Metric;

class SyncPerformance extends SyncCommand
{
    protected $signature = 'sync:performance {--ticker=} {--date=} {--force}';
    protected $description = 'Sync share-performance percentages (day / week / month / year / YTD).';

    protected function metric(): Metric
    {
        return Metric::Performance;
    }
}
