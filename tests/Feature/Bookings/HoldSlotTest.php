<?php

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Bookings\Actions\HoldSlot;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Exceptions\BookingNotAllowed;
use App\Domain\Bookings\Exceptions\SlotTaken;
use App\Domain\Bookings\Models\Booking;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    atLondonTime('2027-03-01 08:00');
    Http::fake(['api.postcodes.io/postcodes/SW1A*' => Http::response(['status' => 200, 'result' => ['latitude' => 51.501, 'longitude' => -0.1416]])]);
    $this->business = bookableBusiness();
    $this->service = $this->business->services()->sole();
    $this->customer = User::factory()->customer()->create();
    $this->car = carFor($this->customer);
});

function london(string $time): CarbonImmutable
{
    return CarbonImmutable::parse($time, 'Europe/London');
}

function hold(array $overrides = []): Booking
{
    $t = test();
    $args = [
        'customer' => $t->customer,
        'service' => $t->service,
        'vehicle' => $t->car,
        'mode' => ServiceMode::Mobile,
        'startsAt' => london('2027-03-02 10:00'),
        'addOnIds' => [],
        'address' => ['address_line_1' => '10 Downing Street', 'town' => 'London', 'postcode' => 'sw1a2aa'],
        ...$overrides,
    ];

    return app(HoldSlot::class)(...$args);
}

it('holds the slot for 15 minutes at the price worked out on the server', function () {
    $addOn = $this->business->addOns()->sole();

    $booking = hold(['addOnIds' => [$addOn->id]]);

    expect($booking)
        ->status->toBe(BookingStatus::PendingPayment)
        ->total_pence->toBe(7500)
        ->duration_min->toBe(150)
        ->postcode->toBe('SW1A 2AA')
        ->vehicle_registration->toBe('AB12CDE')
        ->and($booking->starts_at->equalTo(london('2027-03-02 10:00')))->toBeTrue()
        ->and($booking->ends_at->equalTo(london('2027-03-02 12:30')))->toBeTrue()
        ->and($booking->blocked_until->equalTo(london('2027-03-02 13:00')))->toBeTrue()
        ->and($booking->hold_expires_at->equalTo(now()->addMinutes(15)))->toBeTrue()
        ->and($booking->items->pluck('name')->all())->toBe(['Full valet', 'Pet hair'])
        ->and($booking->events()->sole()->to_status)->toBe(BookingStatus::PendingPayment);
});

it('keeps the price it was sold at when the detailer changes prices', function () {
    $booking = hold();
    $this->service->prices()->update(['price_pence' => 9900]);

    expect($booking->refresh()->total_pence)->toBe(6000)
        ->and($booking->items()->sole()->price_pence)->toBe(6000);
});

it('refuses a time the detailer does not work', function () {
    hold(['startsAt' => london('2027-03-02 07:00')]);
})->throws(SlotTaken::class);

it('refuses a time someone else just took', function () {
    hold();
    $other = User::factory()->customer()->create();

    hold(['customer' => $other, 'vehicle' => carFor($other), 'startsAt' => london('2027-03-02 11:00')]);
})->throws(SlotTaken::class);

it('puts the second customer on another van when there is one', function () {
    $van2 = addStation($this->business, 'van', 'Van 2', 30);
    $first = hold();
    $other = User::factory()->customer()->create();

    $second = hold(['customer' => $other, 'vehicle' => carFor($other)]);

    expect($second->station_id)->toBe($van2->id)->not->toBe($first->station_id);
});

it('has the database refuse overlapping bookings even if the code is bypassed', function () {
    $booking = hold();

    expect(fn () => Booking::create([
        ...$booking->only(['customer_id', 'detailer_business_id', 'station_id', 'vehicle_registration', 'size_class', 'mode', 'duration_min', 'total_pence', 'address_line_1', 'postcode']),
        'status' => BookingStatus::Confirmed,
        'starts_at' => $booking->starts_at->addHour(),
        'ends_at' => $booking->ends_at->addHour(),
        'blocked_until' => $booking->blocked_until->addHour(),
    ]))->toThrow(QueryException::class, 'bookings_no_double_booking');
});

it('frees a slot when its hold runs out', function () {
    $first = hold();
    $this->travel(16)->minutes();
    $other = User::factory()->customer()->create();

    $second = hold(['customer' => $other, 'vehicle' => carFor($other)]);

    expect($second->station_id)->toBe($first->station_id)
        ->and($first->refresh()->status)->toBe(BookingStatus::Expired)
        ->and($first->events()->get()->last()->note)->toBe('Not paid in time');
});

it("refuses someone else's car", function () {
    hold(['vehicle' => carFor(User::factory()->customer()->create())]);
})->throws(BookingNotAllowed::class, 'Choose one of your own cars.');

it('refuses a car size the detailer has not priced', function () {
    hold(['vehicle' => carFor($this->customer, 'van', 'VAN1')]);
})->throws(BookingNotAllowed::class, "isn't offered for Van cars");

it('refuses extras from another service', function () {
    $stray = $this->business->addOns()->create(['name' => 'Engine bay', 'price_pence' => 2000, 'duration_min' => 30]);

    hold(['addOnIds' => [$stray->id]]);
})->throws(BookingNotAllowed::class, 'no longer available');

it('refuses an address outside the travel area', function () {
    Http::fake(['api.postcodes.io/postcodes/M1*' => Http::response(['status' => 200, 'result' => ['latitude' => 53.4794, 'longitude' => -2.2453]])]);

    hold(['address' => ['address_line_1' => '1 Piccadilly', 'postcode' => 'M1 1AA']]);
})->throws(BookingNotAllowed::class, 'outside');

it('needs an address for a mobile job', function () {
    hold(['address' => []]);
})->throws(BookingNotAllowed::class, 'Add the address');

it('limits how many times one customer can hold at once', function () {
    hold(['startsAt' => london('2027-03-02 09:00')]);
    hold(['startsAt' => london('2027-03-03 09:00')]);

    hold(['startsAt' => london('2027-03-04 09:00')]);
})->throws(BookingNotAllowed::class, 'already have times held');

it('refuses businesses that are not bookable', function () {
    $this->business->update(['payouts_enabled' => false]);

    hold();
})->throws(BookingNotAllowed::class);

it('refuses unit jobs for a mobile-only service', function () {
    hold(['mode' => ServiceMode::Unit]);
})->throws(BookingNotAllowed::class);
