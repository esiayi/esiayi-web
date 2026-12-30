<?php

use App\Domain\Bookings\Actions\ExpireHolds;
use App\Domain\Payments\Actions\Reconcile;
use App\Domain\Payments\Jobs\PayDetailers;
use Carbon\CarbonImmutable;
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

Schedule::job(new PayDetailers)->hourly()->name('pay-detailers')->withoutOverlapping();

Artisan::command('payments:reconcile {date?}', function (Reconcile $reconcile, ?string $date = null) {
    $day = $date ? CarbonImmutable::parse($date) : CarbonImmutable::yesterday();
    $problems = $reconcile($day);
    $this->info($problems === [] ? "Ledger matches Stripe for {$day->toDateString()}." : count($problems).' problems sent to staff.');
})->purpose('Compare a day of the ledger with Stripe');

Schedule::command('payments:reconcile')->dailyAt('03:00')->withoutOverlapping();
