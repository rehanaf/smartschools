<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Single sync path for master data: Digisensi REST API (read-only).
Schedule::command('sync:digisensi-api')
    ->hourly()
    ->withoutOverlapping()
    ->appendOutputTo(storage_path('logs/sync-digisensi-api.log'));
