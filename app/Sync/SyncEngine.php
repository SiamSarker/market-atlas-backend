<?php

namespace App\Sync;

use App\MarketData\MarketDataProvider;
use App\Models\ApiCallLog;
use App\Models\Company;
use App\Models\SyncSequence;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

/**
 * The idempotent, sequenced, audited sync engine.
 *
 * Guarantees per (company, metric, business_date):
 *  - IDEMPOTENT: a logical sync runs at most once. Re-running a completed sync is a no-op.
 *  - SEQUENCED:  a per-company lock prevents concurrent runs from clobbering each other.
 *  - AUDITED:    every provider interaction is recorded in api_call_logs, tied to the run uuid.
 *  - REPLAYABLE: a failed run is flagged (issue=true) and re-attempted on the next pass.
 *
 * Metric-specific work is supplied as a task closure so the engine stays generic.
 */
class SyncEngine
{
    /** Seconds before a stale lock (from a crashed run) is considered abandoned. */
    private const LOCK_TTL = 60;

    public function __construct(private readonly MarketDataProvider $provider) {}

    /**
     * @param  Closure(MarketDataProvider, string $businessDate): array{type:string,request:array,response:array,apply:Closure}  $task
     */
    public function run(Company $company, Metric $metric, Carbon $date, Closure $task, bool $force = false): SyncResult
    {
        $businessDate = $date->toDateString();

        // 1. Idempotency: skip if this logical sync already completed.
        $existing = SyncSequence::where('company_id', $company->id)
            ->where('metric', $metric->value)
            ->whereDate('business_date', $businessDate)
            ->first();

        if ($existing && $existing->status === 'completed' && ! $force) {
            return SyncResult::SkippedIdempotent;
        }

        // 2. Concurrency guard: atomically claim the company lock.
        $runUuid = (string) Str::uuid();
        $claimed = Company::where('id', $company->id)
            ->where(fn ($q) => $q
                ->whereNull('sequence_locked_at')
                ->orWhere('sequence_locked_at', '<', now()->subSeconds(self::LOCK_TTL)))
            ->update(['sequence_uuid' => $runUuid, 'sequence_locked_at' => now()]);

        if ($claimed === 0) {
            return SyncResult::SkippedBusy;
        }

        // 3. Open (or reset, if forced/failed) the sequence record.
        $sequence = SyncSequence::updateOrCreate(
            ['company_id' => $company->id, 'metric' => $metric->value, 'business_date' => $businessDate],
            ['uuid' => $runUuid, 'status' => 'running', 'issue' => false, 'message' => null,
             'started_at' => now(), 'finished_at' => null],
        );

        try {
            // 4. Do the provider call (timed) and capture request/response for the audit log.
            $startedNs = hrtime(true);
            $payload = $task($this->provider, $businessDate);
            $durationMs = (int) round((hrtime(true) - $startedNs) / 1e6);

            ApiCallLog::create([
                'sequence_uuid' => $runUuid,
                'type' => $payload['type'],
                'request' => $payload['request'],
                'response' => $payload['response'],
                'status' => 'ok',
                'duration_ms' => $durationMs,
                'created_at' => now(),
            ]);

            // 5. Apply the data transactionally, then advance the cursor + release the lock.
            DB::transaction(function () use ($payload, $company, $metric) {
                ($payload['apply'])();
                Company::where('id', $company->id)->update([
                    $metric->cursorColumn() => now(),
                    'sequence_locked_at' => null,
                ]);
            });

            $sequence->update(['status' => 'completed', 'finished_at' => now()]);

            return SyncResult::Completed;
        } catch (Throwable $e) {
            // 6. Flag the failure (replayable) and release the lock.
            ApiCallLog::create([
                'sequence_uuid' => $runUuid,
                'type' => "{$this->provider->name()}:{$metric->value}:{$company->ticker}",
                'request' => ['ticker' => $company->ticker, 'business_date' => $businessDate],
                'response' => ['error' => $e->getMessage()],
                'status' => 'error',
                'created_at' => now(),
            ]);

            $sequence->update([
                'status' => 'failed',
                'issue' => true,
                'message' => Str::limit($e->getMessage(), 500),
                'finished_at' => now(),
            ]);
            Company::where('id', $company->id)->update(['sequence_locked_at' => null]);

            return SyncResult::Failed;
        }
    }
}
