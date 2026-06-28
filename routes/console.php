<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Per-metric sync feeds, each on its own cadence and advancing independently.
// (Requires the scheduler to be running: `php artisan schedule:work`.)
Schedule::command('sync:quotes')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('sync:performance')->hourly()->withoutOverlapping();
Schedule::command('sync:cash-debt')->dailyAt('18:00')->withoutOverlapping();
Schedule::command('sync:rvol')->dailyAt('18:15')->withoutOverlapping();
