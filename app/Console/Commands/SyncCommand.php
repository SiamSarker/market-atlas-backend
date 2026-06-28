<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Sync\Metric;
use App\Sync\SyncEngine;
use App\Sync\SyncResult;
use App\Sync\SyncTasks;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Base for the per-metric sync commands. Each subclass just names its Metric.
 *
 * Shared options:
 *   --ticker=ACME   limit to one company
 *   --date=Y-m-d    business date (defaults to today) — part of the idempotency key
 *   --force         re-run even if already completed for that (company, metric, date)
 */
abstract class SyncCommand extends Command
{
    abstract protected function metric(): Metric;

    public function handle(SyncEngine $engine): int
    {
        $metric = $this->metric();
        $date = $this->option('date') ? Carbon::parse($this->option('date')) : Carbon::today();
        $force = (bool) $this->option('force');

        $companies = Company::query()
            ->when($this->option('ticker'), fn ($q, $t) => $q->where('ticker', $t))
            ->orderBy('ticker')
            ->get();

        $tally = array_fill_keys(array_map(fn ($r) => $r->value, SyncResult::cases()), 0);

        foreach ($companies as $company) {
            $result = $engine->run($company, $metric, $date, SyncTasks::for($metric, $company), $force);
            $tally[$result->value]++;
        }

        $this->info(sprintf(
            '[%s @ %s] %d completed, %d idempotent-skip, %d busy-skip, %d failed',
            $metric->value,
            $date->toDateString(),
            $tally[SyncResult::Completed->value],
            $tally[SyncResult::SkippedIdempotent->value],
            $tally[SyncResult::SkippedBusy->value],
            $tally[SyncResult::Failed->value],
        ));

        return $tally[SyncResult::Failed->value] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
