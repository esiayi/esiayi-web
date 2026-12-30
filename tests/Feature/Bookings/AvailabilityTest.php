<?php

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Support\Availability;
use App\Models\User;
use Carbon\CarbonImmutable;

beforeEach(function () {
    atLondonTime('2027-03-01 08:00'); // a Monday
    $this->business = bookableBusiness();
    $this->van = $this->business->stations()->sole();
});

function startsOn(string $date, int $minutes, ServiceMode $mode = ServiceMode::Mobile): array
{
    return array_keys(Availability::for(test()->business->refresh(), $mode)->on($date, $minutes));
}

function blockVan($van, string $from, string $to, BookingStatus $status = BookingStatus::Confirmed, ?string $holdUntil = null): void
{
    $customer = User::factory()->customer()->create();
    $start = CarbonImmutable::parse($from, 'Europe/London');
    $end = CarbonImmutable::parse($to, 'Europe/London');

    $van->business->bookings()->create([
        'customer_id' => $customer->id, 'station_id' => $van->id, 'vehicle_registration' => 'X1', 'size_class' => 'small',
        'mode' => 'mobile', 'status' => $status, 'starts_at' => $start, 'ends_at' => $end,
        'blocked_until' => $end->addMinutes($van->travel_buffer_min), 'duration_min' => $start->diffInMinutes($end),
        'total_pence' => 1000, 'address_line_1' => '1 Test Street', 'postcode' => 'SW1A 1AA',
        'hold_expires_at' => $holdUntil ? CarbonImmutable::parse($holdUntil, 'Europe/London') : ($status === BookingStatus::PendingPayment ? now()->addMinutes(15) : null),
    ]);
}

it('offers every quarter hour where the whole job fits before closing', function () {
    $starts = startsOn('2027-03-02', 120);

    expect($starts)->toHaveCount(25)
        ->and($starts[0])->toBe('2027-03-02T09:00:00Z')
        ->and(end($starts))->toBe('2027-03-02T15:00:00Z');
});

it('needs two hours notice', function () {
    atLondonTime('2027-03-02 10:10');

    expect(startsOn('2027-03-02', 60)[0])->toBe('2027-03-02T12:15:00Z');
});

it('keeps travel time free after each booking', function () {
    blockVan($this->van, '2027-03-02 11:00', '2027-03-02 13:00'); // blocked until 13:30

    $starts = startsOn('2027-03-02', 60);

    expect($starts)->toContain('2027-03-02T09:30:00Z') // 09:30 to 10:30, then 30 minutes of travel
        ->not->toContain('2027-03-02T09:45:00Z')
        ->not->toContain('2027-03-02T13:15:00Z')
        ->toContain('2027-03-02T13:30:00Z');
});

it('skips time off', function () {
    $this->business->timeOff()->create([
        'starts_at' => CarbonImmutable::parse('2027-03-02 12:00', 'Europe/London'),
        'ends_at' => CarbonImmutable::parse('2027-03-02 14:00', 'Europe/London'),
    ]);

    $starts = startsOn('2027-03-02', 60);

    expect($starts)->toContain('2027-03-02T11:00:00Z')
        ->not->toContain('2027-03-02T11:15:00Z')
        ->not->toContain('2027-03-02T13:45:00Z')
        ->toContain('2027-03-02T14:00:00Z');
});

it('counts live holds but not ones that ran out', function () {
    blockVan($this->van, '2027-03-02 09:00', '2027-03-02 10:00', BookingStatus::PendingPayment);
    blockVan($this->van, '2027-03-02 14:00', '2027-03-02 15:00', BookingStatus::PendingPayment, holdUntil: '2027-03-01 07:59');
    blockVan($this->van, '2027-03-02 16:00', '2027-03-02 17:00', BookingStatus::Expired);

    $starts = startsOn('2027-03-02', 60);

    expect($starts)->not->toContain('2027-03-02T09:00:00Z')
        ->toContain('2027-03-02T14:00:00Z')
        ->toContain('2027-03-02T16:00:00Z');
});

it('uses a second van when the first is busy', function () {
    $van2 = addStation($this->business, 'van', 'Van 2', 30);
    blockVan($this->van, '2027-03-02 09:00', '2027-03-02 12:00');

    $slots = Availability::for($this->business->refresh(), ServiceMode::Mobile)->on('2027-03-02', 60);

    expect($slots['2027-03-02T09:00:00Z'])->toBe([$van2->id])
        ->and($slots['2027-03-02T13:00:00Z'])->toBe([$this->van->id, $van2->id]);
});

it('keeps local times when the clocks change', function () {
    // Clocks go forward on Sunday 28 March 2027, so 09:00 in London is 08:00 UTC from then on.
    expect(startsOn('2027-03-27', 60)[0])->toBe('2027-03-27T09:00:00Z')
        ->and(startsOn('2027-03-29', 60)[0])->toBe('2027-03-29T08:00:00Z');
});

it('puts unit jobs on bays and mobile jobs on vans', function () {
    $this->business->update(['service_mode' => ServiceMode::Both, 'unit_address' => '1 Unit Road']);
    addStation($this->business, 'bay', 'Bay A', 0, '12:00', '14:00');

    expect(startsOn('2027-03-02', 60, ServiceMode::Unit))->toBe(['2027-03-02T12:00:00Z', '2027-03-02T12:15:00Z', '2027-03-02T12:30:00Z', '2027-03-02T12:45:00Z', '2027-03-02T13:00:00Z']);
});

it('offers nothing past the booking window', function () {
    expect(startsOn('2027-06-01', 60))->toBe([]);
});
