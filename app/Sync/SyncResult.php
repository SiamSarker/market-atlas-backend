<?php

namespace App\Sync;

enum SyncResult: string
{
    case Completed = 'completed';
    case SkippedIdempotent = 'skipped_idempotent'; // already done for this (company, metric, date)
    case SkippedBusy = 'skipped_busy';             // another run holds the company lock
    case Failed = 'failed';                        // errored — flagged on the sequence, replayable
}
