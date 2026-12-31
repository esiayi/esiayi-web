<?php

use App\Domain\Accounts\Jobs\WarnExpiringDocuments;
use App\Domain\Bookings\Actions\ExpireHolds;
use App\Domain\Bookings\Jobs\SendRebookReminders;
use App\Domain\Bookings\Jobs\SendReminders;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Fleet\Jobs\CheckFleetCompliance;
use App\Domain\Payments\Actions\Reconcile;
use App\Domain\Payments\Jobs\PayDetailers;
use App\Domain\Payments\Stripe\StripeGateway;
use App\Domain\Search\AreaPages;
use App\Support\Demo\DemoClock;
use App\Support\Format;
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

Artisan::command('payments:reconcile {date?}', function (Reconcile $reconcile, StripeGateway $stripe, ?string $date = null) {
    if (! $stripe->isConfigured()) {
        $this->warn('Stripe is not set up; nothing to compare.');

        return;
    }

    $day = $date ? CarbonImmutable::parse($date) : CarbonImmutable::yesterday();
    $problems = $reconcile($day);
    $this->info($problems === [] ? "Ledger matches Stripe for {$day->toDateString()}." : count($problems).' problems sent to staff.');
})->purpose('Compare a day of the ledger with Stripe');

Schedule::command('payments:reconcile')->dailyAt('03:00')->withoutOverlapping();

Schedule::job(new SendReminders)->everyFiveMinutes()->name('send-reminders')->withoutOverlapping();
Schedule::job(new SendRebookReminders)->dailyAt('10:00')->timezone(config('app.display_timezone'))->name('send-rebook-reminders')->withoutOverlapping();
Schedule::job(new WarnExpiringDocuments)->dailyAt('08:00')->timezone(config('app.display_timezone'))->name('warn-expiring-documents');
Schedule::job(new CheckFleetCompliance)->dailyAt('07:00')->timezone(config('app.display_timezone'))->name('check-fleet-compliance');

// Local walkthroughs only: move a booking's clock instead of waiting for it.
Artisan::command('demo:start-soon {reference}', function (DemoClock $clock, string $reference) {
    $booking = Booking::where('reference', strtoupper($reference))->firstOrFail();
    $startsAt = $clock->startSoon($booking);
    $this->info("{$booking->reference} now starts at ".Format::local($startsAt)->format('H:i').'. The detailer can start it now.');
})->purpose('Demo: bring a paid booking forward so it starts in five minutes');

Artisan::command('demo:skip-ahead {reference}', function (DemoClock $clock, string $reference) {
    $booking = Booking::where('reference', strtoupper($reference))->firstOrFail();
    $payout = $clock->skipAhead($booking);
    $this->info($payout
        ? "{$booking->reference} finished two days ago. Paid ".Format::money($payout->amount_pence)." to {$booking->business->name} (Stripe transfer {$payout->stripe_transfer_id})."
        : "{$booking->reference} finished two days ago, but nothing was paid: ".$clock->whyNotPaid($booking));
})->purpose('Demo: pretend a paid job finished two days ago and pay the detailer');

// Area pages go live or come down as detailers join, leave or change how far they travel.
Schedule::call(fn () => app(AreaPages::class)->refresh())->dailyAt('05:00')->name('refresh-area-pages')->withoutOverlapping();
Artisan::command('seo:refresh-areas', function () {
    $live = app(AreaPages::class)->refresh();
    $this->info(count($live).' area pages live: '.implode(', ', array_keys($live)));
})->purpose('Work out which postcode districts have detailers, for area pages and the sitemap');
