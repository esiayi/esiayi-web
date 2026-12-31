<?php

use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Models\Booking;
use App\Support\Demo\DemoClock;
use Database\Seeders\LocalDemoSeeder;
use Database\Seeders\ServiceCategorySeeder;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    atLondonTime('2027-03-01 08:00');
    Notification::fake();
});

it('brings a paid booking forward so the detailer can start it now', function () {
    [$booking] = paidBooking();
    $length = $booking->starts_at->diffInMinutes($booking->ends_at);

    $this->artisan('demo:start-soon', ['reference' => strtolower($booking->reference)])
        ->expectsOutputToContain('now starts at 08:05')
        ->assertSuccessful();

    $booking->refresh();
    expect($booking->starts_at->equalTo(now()->addMinutes(5)))->toBeTrue()
        ->and($booking->starts_at->diffInMinutes($booking->ends_at))->toBe($length)
        ->and($booking->status)->toBe(BookingStatus::Confirmed);
});

it('skips the 48 hour wait and pays the detailer through Stripe', function () {
    [$booking, $stripe] = paidBooking();

    $this->artisan('demo:skip-ahead', ['reference' => $booking->reference])
        ->expectsOutputToContain('Paid £51 to')
        ->assertSuccessful();

    $booking->refresh();
    expect($booking->status)->toBe(BookingStatus::PaidOut)
        ->and($booking->completed_at->lessThan(now()->subHours(48)))->toBeTrue()
        ->and($booking->payout->amount_pence)->toBe(5100);
});

it('says why nothing was paid when the detailer has no payouts', function () {
    [$booking] = paidBooking();
    $booking->business->update(['payouts_enabled' => false]);

    $this->artisan('demo:skip-ahead', ['reference' => $booking->reference])
        ->expectsOutputToContain("hasn't connected payouts with Stripe yet")
        ->assertSuccessful();

    expect($booking->refresh()->status)->toBe(BookingStatus::Completed)->and($booking->payout)->toBeNull();
});

it('refuses to touch anything but a local copy', function () {
    [$booking] = paidBooking();
    app()->detectEnvironment(fn () => 'production');

    expect(fn () => app(DemoClock::class)->startSoon($booking))->toThrow(RuntimeException::class, 'only run on a local copy');
});

it('seeds nothing for the rest of today, so a walkthrough booking can be started now', function () {
    Storage::fake(config('filesystems.documents_disk'));
    $this->seed([ServiceCategorySeeder::class, LocalDemoSeeder::class]);

    expect(Booking::where('blocked_until', '>', now())->where('starts_at', '<', now()->endOfDay())->exists())->toBeFalse()
        ->and(Booking::where('starts_at', '>', now())->count())->toBe(1);
});
