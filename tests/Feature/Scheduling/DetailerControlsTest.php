<?php

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Bookings\Actions\HoldSlot;
use App\Domain\Bookings\Exceptions\BookingNotAllowed;
use App\Domain\Bookings\Support\Availability;
use App\Filament\Partner\Resources\Bookings\Pages\ViewBooking;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    atLondonTime('2027-03-01 08:00');
    Notification::fake();
});

it('uses the detailer\'s own minimum notice instead of the standard one', function () {
    $business = bookableBusiness(['min_notice_minutes' => 1440]);

    $today = Availability::for($business, ServiceMode::Mobile)->on('2027-03-01', 120);
    $tomorrow = Availability::for($business, ServiceMode::Mobile)->on('2027-03-02', 120);

    expect($today)->toBe([])
        ->and(array_key_first($tomorrow))->toBe('2027-03-02T09:00:00Z');
});

it('stops offering dates past how far ahead the detailer takes bookings', function () {
    $business = bookableBusiness(['max_days_ahead' => 14]);

    expect(Availability::for($business, ServiceMode::Mobile)->on('2027-03-20', 120))->toBe([])
        ->and(Availability::for($business, ServiceMode::Mobile)->on('2027-03-10', 120))->not->toBe([]);
});

it('lets a detailer stop taking bookings from a customer', function () {
    [$booking] = paidBooking();
    $owner = $booking->business->owners()->first();
    $this->actingAs($owner);
    Filament::setCurrentPanel(Filament::getPanel('partner'));
    Filament::setTenant($booking->business);
    Filament::bootCurrentPanel();

    Livewire::test(ViewBooking::class, ['record' => $booking->reference])
        ->callAction('blockCustomer', ['reason' => 'Abusive to staff'])
        ->assertHasNoActionErrors();

    expect(fn () => app(HoldSlot::class)($booking->customer, $booking->service, $booking->customer->vehicles()->first(), ServiceMode::Unit, CarbonImmutable::parse('2027-03-05 10:00', 'Europe/London')))
        ->toThrow(BookingNotAllowed::class, "can't take your booking");
});
