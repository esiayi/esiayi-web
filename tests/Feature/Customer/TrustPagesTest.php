<?php

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Bookings\Actions\ExpireHolds;
use App\Domain\Bookings\Actions\HoldSlot;
use App\Domain\Bookings\Notifications\HoldRanOut;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;

it('explains the ESIAYI Guarantee and links it from detailer pages', function () {
    atLondonTime('2027-03-01 08:00');
    $business = bookableBusiness();

    $this->get(route('legal.guarantee'))->assertOk()->assertSee('The ESIAYI Guarantee')->assertSee('put it right for free');
    $this->get(route('detailers.show', $business))->assertSee('Covered by the');
});

it('shows the registered company details in the footer once they are set', function () {
    config(['legal.company_name' => 'Esiayi Ltd', 'legal.company_number' => '12345678', 'legal.registered_office' => '1 High Street, London']);

    $this->get(route('home'))->assertSee('Esiayi Ltd')->assertSee('company 12345678, 1 High Street, London');
});

it('nudges a customer whose hold ran out, once a day', function () {
    atLondonTime('2027-03-01 08:00');
    Notification::fake();
    $customer = User::factory()->customer()->create();
    $business = bookableBusiness(['service_mode' => 'unit', 'unit_address' => '1 Unit Road'], ServiceMode::Unit);
    $hold = fn (string $at) => app(HoldSlot::class)($customer, $business->services()->sole(), $customer->vehicles()->first() ?? carFor($customer), ServiceMode::Unit, CarbonImmutable::parse($at, 'Europe/London'));
    $hold('2027-03-02 10:00');
    $hold('2027-03-03 10:00');

    $this->travel(20)->minutes();
    app(ExpireHolds::class)();

    Notification::assertSentToTimes($customer, HoldRanOut::class, 1);
});
