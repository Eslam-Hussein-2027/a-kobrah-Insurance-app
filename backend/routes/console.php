<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Paid policies the authority has not issued yet (live link): try again.
Schedule::command('regulator:issue-pending')->everyFiveMinutes()->withoutOverlapping();

// Paid travel policies Euro Assist has not published yet: try again.
Schedule::command('euroassist:publish-pending')->everyFiveMinutes()->withoutOverlapping();

// Expired sign-in tokens (staff after a working day, customers after months) are removed daily.
Schedule::command('sanctum:prune-expired --hours=24')->daily();
