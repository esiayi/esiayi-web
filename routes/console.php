<?php

use App\Domain\Bookings\Actions\ExpireHolds;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('bookings:expire-holds', function (ExpireHolds $expireHolds) {
    $this->info($expireHolds().' holds expired.');
})->purpose('Free the slots of bookings that were not paid in time');

Schedule::command('bookings:expire-holds')->everyMinute()->withoutOverlapping();
