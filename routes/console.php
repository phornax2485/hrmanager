<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('vacation-periods:prepare-upcoming')->dailyAt('03:00');
Schedule::command('holiday-requests:mark-taken')->dailyAt('04:00');
