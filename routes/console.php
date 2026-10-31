<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Day-before lesson reminders, checked every hour (needs schedule:work running).
Schedule::command('bookings:remind')->hourly()->withoutOverlapping();
