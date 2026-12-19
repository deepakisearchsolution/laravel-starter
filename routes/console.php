<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('app:backup')
    ->dailyAt((string) config('backup.time', '02:00'))
    ->when(fn (): bool => (bool) config('backup.enabled', false))
    ->withoutOverlapping();

Schedule::command('mail:process-queue --limit=25')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('log:send-daily')
    ->dailyAt((string) config('logging.daily_report.time', '23:59'))
    ->when(fn (): bool => (bool) config('logging.daily_report.enabled', true))
    ->withoutOverlapping();
