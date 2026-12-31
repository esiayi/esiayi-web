<?php

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Bookings\Actions\HoldSlot;
use App\Domain\Bookings\Actions\RequestSizeTopUp;
use App\Domain\Catalogue\Enums\SizeClass;
use App\Domain\Payments\Support\FeePolicy;
use App\Livewire\BookService;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    atLondonTime('2027-03-01 08:00');
    Notification::fake();
    config(['payments.fee_percent' => 20, 'payments.repeat_fee_percent' => 10, 'payments.own_client_fee_percent' => 5]);
});

function holdFor(User $customer, $business, string $at = '2027-03-10 10:00', bool $viaOwnLink = false)
{
    return app(HoldSlot::class)($customer, $business->services()->sole(), $customer->vehicles()->first() ?? carFor($customer), ServiceMode::Unit, CarbonImmutable::parse($at, 'Europe/London'), viaOwnLink: $viaOwnLink);
}

it('charges the new-customer rate on a first booking that ESIAYI brought in', function () {
    [$booking] = paidBooking();

    expect($booking->fee_kind)->toBe(FeePolicy::NEW_CLIENT)
        ->and($booking->fee_percent)->toBe(20.0)
        ->and($booking->fee_pence)->toBe(1200);
});

it('charges the repeat rate when the customer booked this detailer in the last year', function () {
    [$first] = paidBooking();

    $second = holdFor($first->customer, $first->business);

    expect($second->fee_kind)->toBe(FeePolicy::REPEAT)->and($second->fee_pence)->toBe(600);
});

it('counts a customer who came through the detailer\'s own link as their client, on every booking', function () {
    [$seed] = paidBooking();
    $business = $seed->business;
    $customer = User::factory()->customer()->create();

    $first = holdFor($customer, $business, viaOwnLink: true);
    $later = holdFor($customer, $business, '2027-03-11 10:00');

    expect($first->fee_kind)->toBe(FeePolicy::OWN_CLIENT)->and($first->fee_pence)->toBe(300)
        ->and($later->fee_kind)->toBe(FeePolicy::OWN_CLIENT);
});

it('does not let the own link claim a customer ESIAYI already brought to that detailer', function () {
    [$first] = paidBooking();

    $again = holdFor($first->customer, $first->business, viaOwnLink: true);

    expect($again->fee_kind)->toBe(FeePolicy::REPEAT);
});

it('remembers the detailer link for the visit without a tracking cookie', function () {
    [$seed] = paidBooking();

    $this->get(route('detailers.own-link', $seed->business))
        ->assertRedirect(route('detailers.show', $seed->business))
        ->assertSessionHas(BookService::OWN_LINK_SESSION, $seed->business->id)
        ->assertCookieMissing('esiayi_via');
});

it('works out a size difference at the rate the booking was sold at', function () {
    [$booking] = paidBooking();

    $topUp = app(RequestSizeTopUp::class)($booking, SizeClass::Medium, $booking->business->owners()->first());

    expect($topUp->fee_pence)->toBe(200)->and($topUp->detailer_share_pence)->toBe(800);
});
