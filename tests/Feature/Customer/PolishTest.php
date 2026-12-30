<?php

use App\Domain\Accounts\Enums\ServiceMode;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    atLondonTime('2027-03-01 08:00');
    Notification::fake();
    Http::fake(['api.postcodes.io/postcodes/*' => Http::response(['status' => 200, 'result' => ['latitude' => 51.4965, 'longitude' => -0.1447]])]);
});

it('lets a customer put a paid booking in their calendar', function () {
    [$booking] = paidBooking();

    $response = $this->actingAs($booking->customer)->get(route('bookings.calendar', $booking));

    $response->assertOk()->assertHeader('Content-Type', 'text/calendar; charset=utf-8');
    expect($response->getContent())
        ->toContain('BEGIN:VEVENT')
        ->toContain('DTSTART:20270302T100000Z')
        ->toContain("UID:{$booking->reference}@esiayi")
        ->toContain('1 Unit Road');
    $this->actingAs(User::factory()->customer()->create())->get(route('bookings.calendar', $booking))->assertNotFound();
});

it('sorts search by rating and price and filters to mobile or unit', function () {
    $mobile = bookableBusiness(['name' => 'Mobile Only', 'payouts_enabled' => true]);
    $unit = bookableBusiness(['name' => 'Unit Only', 'service_mode' => ServiceMode::Unit, 'unit_address' => '1 Unit Road', 'coverage_miles' => null], ServiceMode::Unit);
    $unit->services()->first()->prices()->update(['price_pence' => 3000]);

    $this->get('/detailers?postcode=SW1V1AA&where=unit')->assertSeeText('Unit Only')->assertDontSeeText('Mobile Only');
    $this->get('/detailers?postcode=SW1V1AA&where=mobile')->assertSeeText('Mobile Only')->assertDontSeeText('Unit Only');
    $this->get('/detailers?postcode=SW1V1AA&sort=price')->assertSeeTextInOrder(['Unit Only', 'Mobile Only']);
});

it('shows the next free time in search results and on the detailer page', function () {
    $business = bookableBusiness(['name' => 'Bright Detailing']);

    $this->get('/detailers?postcode=SW1V1AA')->assertSeeText('Next free Mon 1 Mar, 10:00');
    $this->get(route('detailers.show', $business))->assertSeeText('Mon 1 Mar, 10:00');
});

it('shows friendly error pages', function () {
    $this->get('/no-such-page')->assertNotFound()->assertSeeText("We can't find that page");
});
