<?php

namespace App\Http\Controllers;

use App\Models\ApiCallLog;
use App\Models\SyncSequence;

class SyncController extends Controller
{
    /** Recent sync runs — shows status / idempotency / failures at a glance. */
    public function sequences()
    {
        return SyncSequence::query()
            ->with('company:id,ticker')
            ->latest('id')
            ->limit(100)
            ->get();
    }

    /** Recent provider call audit trail. */
    public function logs()
    {
        return ApiCallLog::query()
            ->latest('id')
            ->limit(100)
            ->get();
    }
}
