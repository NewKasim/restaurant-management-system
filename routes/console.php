<?php

use App\Services\ReservationService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Mark tables "Reserved" shortly before a booking (also runs when floor / reservations pages open).
// Production: add cron `* * * * * php artisan schedule:run`.
Artisan::command('reservations:sync', function (ReservationService $reservations) {
    $reservations->syncTableStatuses();
    $this->info('Table reservation status synced.');
})->purpose('Mark tables reserved for upcoming bookings');

Schedule::command('reservations:sync')->everyFiveMinutes();
