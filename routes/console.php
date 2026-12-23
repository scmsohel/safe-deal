<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Needs the cron line that scripts/setup-server.sh installs.
Schedule::command('safedeal:process-deadlines')->everyMinute()->withoutOverlapping();
Schedule::command('safedeal:purge-kyc-images')->daily();
