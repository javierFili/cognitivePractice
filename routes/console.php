<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Weekly progress reports for the week that just ended (Monday early morning, server time).
Schedule::command('reports:weekly')->weeklyOn(1, '06:00')->withoutOverlapping()->onOneServer();

// Empirical item statistics for content review (v1.2): nightly, read-only for the engine.
Schedule::command('content:item-stats')->dailyAt('03:30')->withoutOverlapping()->onOneServer();
