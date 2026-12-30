<?php

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Bookings\Actions\HoldSlot;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

function heldBooking()
{
    atLondonTime('2027-03-01 08:00');
    $business = bookableBusiness(serviceMode: ServiceMode::Unit, overrides: ['service_mode' => ServiceMode::Unit, 'unit_address' => '1 Unit Road']);
    $customer = User::factory()->customer()->create();

    return app(HoldSlot::class)($customer, $business->services()->sole(), carFor($customer), ServiceMode::Unit, CarbonImmutable::parse('2027-03-02 10:00', 'Europe/London'));
}

it('allows only the moves in the plan', function (BookingStatus $from, BookingStatus $to, bool $allowed) {
    expect($from->canBecome($to))->toBe($allowed);
})->with([
    [BookingStatus::PendingPayment, BookingStatus::Confirmed, true],
    [BookingStatus::PendingPayment, BookingStatus::Expired, true],
    [BookingStatus::PendingPayment, BookingStatus::Completed, false],
    [BookingStatus::Confirmed, BookingStatus::InProgress, true],
    [BookingStatus::Confirmed, BookingStatus::PaidOut, false],
    [BookingStatus::InProgress, BookingStatus::Completed, true],
    [BookingStatus::Expired, BookingStatus::Confirmed, false],
    [BookingStatus::Refunded, BookingStatus::Confirmed, false],
]);

it('records who changed the status and when', function () {
    $booking = heldBooking();
    $staff = User::factory()->staff()->create();

    $booking->moveTo(BookingStatus::Confirmed, $staff, 'Paid by card');

    $event = $booking->events()->get()->last();
    expect($booking->refresh()->status)->toBe(BookingStatus::Confirmed)
        ->and($event->from_status)->toBe(BookingStatus::PendingPayment)
        ->and($event->actor_id)->toBe($staff->id)
        ->and($event->note)->toBe('Paid by card');
});

it('refuses a move that is not in the plan', function () {
    heldBooking()->moveTo(BookingStatus::Completed);
})->throws(DomainException::class);

it('keeps the double booking constraint in step with the statuses that block time', function () {
    $definition = DB::scalar("SELECT pg_get_constraintdef(oid) FROM pg_constraint WHERE conname = 'bookings_no_double_booking'");

    foreach (BookingStatus::cases() as $status) {
        expect(str_contains($definition, "'{$status->value}'"))->toBe($status->blocksTime(), $status->value);
    }
});

it('expires holds that were not paid in time', function () {
    $booking = heldBooking();
    $this->travel(16)->minutes();

    $this->artisan('bookings:expire-holds')->expectsOutput('1 holds expired.')->assertSuccessful();

    expect($booking->refresh()->status)->toBe(BookingStatus::Expired);
});
