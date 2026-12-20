<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Cancel pending bookings the owner did not answer within config('restaurant.pending_release_hours').
Schedule::command('bookings:release-pending')->everyFiveMinutes();

// Send WhatsApp reminders about 24 hours before confirmed bookings with consent.
Schedule::command('bookings:send-reminders')->everyFifteenMinutes();
