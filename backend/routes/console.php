<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Paid policies the authority has not issued yet (live link): try again.
Schedule::command('regulator:issue-pending')->everyFiveMinutes()->withoutOverlapping();
