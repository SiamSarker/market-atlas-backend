<?php

namespace App\Console\Commands;

use App\Models\Company;
use App\Sync\Metric;
use App\Sync\SyncEngine;
use App\Sync\SyncTasks;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

/**
 * Seed the rolling volume baseline by running the quote sync across past business
 * days (oldest → newest). Each date gets its own idempotency key, so re-running is
 * safe. Today's quote ends up current. Run sync:rvol afterwards for meaningful RVol.
 */
class SyncBackfill extends Command
{
    protected $signature = 'sync:backfill {--days=70} {--ticker=}';
    protected $description = 'Backfill historical volume samples so RVol has a baseline.';

    public function handle(SyncEngine $engine): int
    {
        $days = (int) $this->option('days');
        $companies = Company::query()
            ->when($this->option('ticker'), fn ($q, $t) => $q->where('ticker', $t))
            ->get();

        $this->info("Backfilling {$days} days for {$companies->count()} companies…");
        $bar = $this->output->createProgressBar($days);

        // Oldest → newest so the final pass leaves today's values current.
        // Past dates stay idempotent on re-run; today is forced so the company's
        // current price/volume always ends on today rather than the last history pass.
        for ($i = $days; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $forceToday = ($i === 0);
            foreach ($companies as $company) {
                $engine->run($company, Metric::Quote, $date, SyncTasks::for(Metric::Quote, $company), $forceToday);
            }
            $bar->advance();
        }

        $bar->finish();
        $this->newLine();
        $this->info('Backfill done. Run `php artisan sync:rvol` for the baseline-derived RVol.');

        return self::SUCCESS;
    }
}
