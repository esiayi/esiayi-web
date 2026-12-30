<?php

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Bookings\Actions\CancelBooking;
use App\Domain\Bookings\Actions\HoldSlot;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Exceptions\BookingNotAllowed;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Fleet\Enums\RentalStatus;
use App\Domain\Fleet\Exceptions\CourtesyCarUnavailable;
use App\Domain\Fleet\Models\Rental;
use App\Domain\Payments\Actions\StartPayment;
use App\Domain\Payments\Actions\SyncPaymentIntent;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    atLondonTime('2027-03-01 08:00');
    Notification::fake();
    config(['fleet.enabled' => true]);
    $this->stripe = fakeStripe();
});

it('reserves a car for the job plus half an hour either side, then cleaning time', function () {
    $car = fleetCar();

    $booking = bookingWithCar();

    $rental = $booking->rental;
    $london = fn (string $t) => CarbonImmutable::parse($t, 'Europe/London');
    expect($rental->fleet_vehicle_id)->toBe($car->id)
        ->and($rental->status)->toBe(RentalStatus::Reserved)
        ->and($rental->starts_at->equalTo($london('2027-03-02 09:30')))->toBeTrue()
        ->and($rental->ends_at->equalTo($london('2027-03-02 12:30')))->toBeTrue()
        ->and($rental->blocked_until->equalTo($london('2027-03-02 13:00')))->toBeTrue();
});

it('adds the car to the price but keeps it out of the detailer\'s share', function () {
    fleetCar();

    $booking = bookingWithCar();

    expect($booking)
        ->total_pence->toBe(8500)
        ->fee_pence->toBe(900)
        ->detailer_share_pence->toBe(5100)
        ->and($booking->items->pluck('name')->all())->toBe(['Full valet', 'Courtesy car']);
});

it('needs an approved driver check that covers the day', function (array $check) {
    fleetCar();
    $customer = User::factory()->customer()->create();
    approvedDriver($customer, $check);

    bookingWithCar($customer);
})->with([
    'waiting' => [['status' => 'pending', 'approved_until' => null]],
    'refused' => [['status' => 'rejected', 'approved_until' => null]],
    'run out' => [['approved_until' => '2027-03-01']],
])->throws(BookingNotAllowed::class, 'approved driver check');

it('offers cars only for jobs at a unit', function () {
    fleetCar();
    $business = bookableBusiness();
    $customer = User::factory()->customer()->create();
    approvedDriver($customer);

    app(HoldSlot::class)($customer, $business->services()->sole(), carFor($customer), ServiceMode::Mobile, CarbonImmutable::parse('2027-03-02 10:00', 'Europe/London'),
        address: ['address_line_1' => '1 Road', 'postcode' => 'SW1A 1AA'], courtesyCar: true);
})->throws(BookingNotAllowed::class, 'only for jobs at a detailer');

it('gives the second customer the other car, and refuses a third without leaving a booking behind', function () {
    Http::fake();
    $first = fleetCar();
    $second = fleetCar();

    expect(bookingWithCar()->rental->fleet_vehicle_id)->toBe($first->id)
        ->and(bookingWithCar()->rental->fleet_vehicle_id)->toBe($second->id);

    $before = Booking::count();
    expect(fn () => bookingWithCar())->toThrow(CourtesyCarUnavailable::class)
        ->and(Booking::count())->toBe($before);
});

it('does not offer cars that are off the road or whose MOT runs out before the hire ends', function () {
    fleetCar(['on_road' => false]);
    fleetCar(['mot_due' => '2027-03-01']);

    bookingWithCar();
})->throws(CourtesyCarUnavailable::class);

it('frees the car when the booking is not paid in time', function () {
    fleetCar();
    $booking = bookingWithCar();
    $this->travel(16)->minutes();

    $this->artisan('bookings:expire-holds');

    expect($booking->rental->refresh()->status)->toBe(RentalStatus::Cancelled);
});

it('refunds the car too when the detailer cancels', function () {
    fleetCar();
    $booking = bookingWithCar();
    $intent = app(StartPayment::class)($booking);
    app(SyncPaymentIntent::class)($this->stripe->succeed($intent->id));

    app(CancelBooking::class)($booking->refresh(), BookingStatus::CancelledByDetailer, $booking->business->owners()->first() ?? User::factory()->staff()->create(), 'Ill');

    expect($this->stripe->callsTo('createRefund')[0]['params']['amount'])->toBe(8500)
        ->and($booking->rental->refresh()->status)->toBe(RentalStatus::Cancelled);
});

it('creates one Stripe customer per person and saves their card', function () {
    fleetCar();
    fleetCar();
    $booking = bookingWithCar();
    $customer = $booking->customer;

    app(StartPayment::class)($booking);
    app(StartPayment::class)(bookingWithCar($customer->refresh()));

    $create = $this->stripe->callsTo('createPaymentIntent')[0]['params'];
    expect($create['setup_future_usage'])->toBe('off_session')
        ->and($create['customer'])->toBe($customer->refresh()->stripe_customer_id)
        ->and($this->stripe->callsTo('createCustomer'))->toHaveCount(1);
});

it('keeps the double hire constraint in step with the statuses that block a car', function () {
    $definition = DB::scalar("SELECT pg_get_constraintdef(oid) FROM pg_constraint WHERE conname = 'rentals_no_double_hire'");

    foreach (RentalStatus::cases() as $status) {
        expect(str_contains($definition, "'{$status->value}'"))->toBe(in_array($status, RentalStatus::blocking(), true), $status->value);
    }
});

it('has the database refuse an overlapping hire written directly', function () {
    $car = fleetCar();
    $rental = bookingWithCar()->rental;
    $otherBooking = $rental->booking->replicate(['reference']);
    $otherBooking->starts_at = $rental->booking->starts_at->addDay();
    $otherBooking->ends_at = $rental->booking->ends_at->addDay();
    $otherBooking->blocked_until = $rental->booking->blocked_until->addDay();
    $otherBooking->save();

    expect(fn () => Rental::create([
        'booking_id' => $otherBooking->id, 'fleet_vehicle_id' => $car->id, 'customer_id' => $rental->customer_id, 'status' => RentalStatus::Reserved,
        'starts_at' => $rental->starts_at->addHour(), 'ends_at' => $rental->ends_at->addHour(), 'blocked_until' => $rental->blocked_until->addHour(),
        'price_pence' => 2500, 'deposit_pence' => 25000,
    ]))->toThrow(QueryException::class, 'rentals_no_double_hire');
});
