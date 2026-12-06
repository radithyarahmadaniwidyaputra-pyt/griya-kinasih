<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('bills:check-overdue')->everyFiveMinutes();
Schedule::command('bills:generate-recurring')->dailyAt('01:00');
Schedule::command('rentals:activate-pending')->dailyAt('00:01');
Schedule::command('rentals:complete')->dailyAt('00:05');
Schedule::command('waiting-lists:process-expired')->everyTenMinutes();
