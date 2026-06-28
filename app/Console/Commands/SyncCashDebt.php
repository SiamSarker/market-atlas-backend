<?php

namespace App\Console\Commands;

use App\Sync\Metric;

class SyncCashDebt extends SyncCommand
{
    protected $signature = 'sync:cash-debt {--ticker=} {--date=} {--force}';
    protected $description = 'Sync cash & debt, then derive enterprise value and net cash.';

    protected function metric(): Metric
    {
        return Metric::CashDebt;
    }
}
