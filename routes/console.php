<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Mark tables "Reserved" shortly before a booking (also runs when floor / reservations pages open).
// Production: add cron `* * * * * php artisan schedule:run`.
Artisan::command('reservations:sync', function (\App\Services\ReservationService $reservations) {
    $reservations->syncTableStatuses();
    $this->info('Table reservation status synced.');
})->purpose('Mark tables reserved for upcoming bookings');

\Illuminate\Support\Facades\Schedule::command('reservations:sync')->everyFiveMinutes();
