<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Remove bills whose expiration date has been reached (runs in the `scheduler` container)
Schedule::command('bills:prune-expired')->daily()->withoutOverlapping();

// Daily goal reminders: each user is checked against their own time and timezone
Schedule::command('goals:send-reminders')->everyFiveMinutes()->withoutOverlapping();
