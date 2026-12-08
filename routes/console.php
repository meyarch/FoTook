<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('bookings:expire-pending', function (): void {
    $expired = \App\Models\Booking::expirePendingRequests();
    $this->info("Expired {$expired} pending booking(s) and refunded escrow.");
})->purpose('Expire unanswered paid booking requests and refund escrow');

Schedule::command('bookings:expire-pending')->everyMinute()->withoutOverlapping();
