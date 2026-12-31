<?php

use App\Domain\Fleet\Actions\CarHandover;
use App\Domain\Fleet\Enums\RentalStatus;
use App\Domain\Fleet\Notifications\DamageCharged;
use App\Domain\Payments\Actions\Reconcile;
use App\Domain\Payments\Actions\StartPayment;
use App\Domain\Payments\Actions\SyncPaymentIntent;
use App\Domain\Payments\Enums\LedgerType;
use App\Domain\Payments\Models\LedgerEntry;
use App\Domain\Payments\Notifications\StaffAlert;
use App\Domain\Payments\Support\IdempotencyKey;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Stripe\StripeObject;

beforeEach(function () {
    atLondonTime('2027-03-01 08:00');
    Notification::fake();
    config(['fleet.enabled' => true]);
    $this->stripe = fakeStripe();
    $this->staff = User::factory()->staff()->create();
    $this->car = fleetCar();
    $booking = bookingWithCar();
    $intent = app(StartPayment::class)($booking);
    $this->paid = $this->stripe->succeed($intent->id);
    app(SyncPaymentIntent::class)($this->paid);
    $this->rental = $booking->refresh()->rental;
    atLondonTime('2027-03-02 09:30');
});

function inspection(int $mileage = 12010, int $fuel = 8): array
{
    return ['fuel_eighths' => $fuel, 'mileage' => $mileage, 'photos' => ['fleet/1.jpg', 'fleet/2.jpg'], 'notes' => null];
}

it('hands the car over and holds the deposit on the card the customer paid with', function () {
    app(CarHandover::class)->handOver($this->rental, $this->staff, inspection(), 'Ada Lovelace');

    $hold = $this->stripe->callsTo('createPaymentIntent')[1];
    expect($hold['key'])->toBe(IdempotencyKey::for($this->rental, 'deposit'))
        ->and($hold['params'])->toMatchArray([
            'amount' => 25000, 'capture_method' => 'manual', 'off_session' => true, 'confirm' => true,
            'payment_method' => $this->paid->payment_method, 'customer' => $this->rental->customer->stripe_customer_id,
        ])
        ->and($this->rental->refresh())
        ->status->toBe(RentalStatus::CheckedOut)
        ->deposit_status->toBe('held')
        ->agreement_signed_name->toBe('Ada Lovelace')
        ->and($this->rental->inspections()->sole()->stage)->toBe('handover')
        ->and($this->car->refresh()->mileage)->toBe(12010);
});

it('tells staff when the bank wants the customer to confirm the deposit', function () {
    $this->stripe->declineOffSession = true;

    app(CarHandover::class)->handOver($this->rental, $this->staff, inspection(), 'Ada Lovelace');

    expect($this->rental->refresh()->deposit_status)->toBe('failed');
    Notification::assertSentTo($this->staff, StaffAlert::class, fn ($n) => str_contains($n->subject, 'No deposit hold'));
});

it('needs photos at handover', function () {
    app(CarHandover::class)->handOver($this->rental, $this->staff, [...inspection(), 'photos' => []], 'Ada Lovelace');
})->throws(DomainException::class, 'photos');

it('releases the deposit when the car comes back fine', function () {
    app(CarHandover::class)->handOver($this->rental, $this->staff, inspection(), 'Ada Lovelace');
    atLondonTime('2027-03-02 12:20');

    app(CarHandover::class)->takeBack($this->rental->refresh(), $this->staff, inspection(12030));

    expect($this->rental->refresh())
        ->status->toBe(RentalStatus::Closed)
        ->deposit_status->toBe('released')
        ->and($this->stripe->callsTo('cancelPaymentIntent'))->toHaveCount(1)
        ->and($this->rental->inspections()->pluck('stage')->all())->toBe(['handover', 'return']);
});

it('takes part of the deposit for damage and tells the customer', function () {
    app(CarHandover::class)->handOver($this->rental, $this->staff, inspection(), 'Ada Lovelace');

    app(CarHandover::class)->takeBack($this->rental->refresh(), $this->staff, [...inspection(12030), 'notes' => 'Scrape on the rear bumper'], damagePence: 15000);

    $capture = $this->stripe->callsTo('capturePaymentIntent')[0];
    expect($capture['params']['amount_to_capture'])->toBe(15000)
        ->and($this->rental->refresh())->status->toBe(RentalStatus::DamageClaim)->damage_charged_pence->toBe(15000)->deposit_status->toBe('captured')
        ->and(LedgerEntry::where('type', LedgerType::Charge)->pluck('amount_pence')->sort()->values()->all())->toBe([8500, 15000]);
    Notification::assertSentTo($this->rental->customer, DamageCharged::class);
});

it('charges the saved card for damage beyond the deposit', function () {
    app(CarHandover::class)->handOver($this->rental, $this->staff, inspection(), 'Ada Lovelace');

    app(CarHandover::class)->takeBack($this->rental->refresh(), $this->staff, inspection(12030), damagePence: 40000);

    $offSession = collect($this->stripe->callsTo('createPaymentIntent'))->last()['params'];
    expect($this->stripe->callsTo('capturePaymentIntent')[0]['params']['amount_to_capture'])->toBe(25000)
        ->and($offSession)->toMatchArray(['amount' => 15000, 'off_session' => true])
        ->and($offSession)->not->toHaveKey('capture_method')
        ->and($this->rental->refresh()->damage_charged_pence)->toBe(40000);
});

it('charges the saved card when the deposit hold has lapsed', function () {
    app(CarHandover::class)->handOver($this->rental, $this->staff, inspection(), 'Ada Lovelace');
    $this->travel(7)->days();

    app(CarHandover::class)->takeBack($this->rental->refresh(), $this->staff, inspection(12500), damagePence: 10000);

    expect($this->stripe->callsTo('capturePaymentIntent'))->toBe([])
        ->and($this->stripe->callsTo('cancelPaymentIntent'))->toHaveCount(1)
        ->and(collect($this->stripe->callsTo('createPaymentIntent'))->last()['params']['amount'])->toBe(10000);
});

it('leaves uncaptured deposit holds out of reconciliation and counts what was captured', function () {
    $bookingCharge = $this->paid->latest_charge;
    app(CarHandover::class)->handOver($this->rental, $this->staff, inspection(), 'Ada Lovelace');
    $now = now()->getTimestamp();
    $this->stripe->listed['charges'] = [
        StripeObject::constructFrom(['id' => $bookingCharge, 'amount' => 8500, 'status' => 'succeeded', 'captured' => true, 'created' => CarbonImmutable::parse('2027-03-01 08:00', 'Europe/London')->getTimestamp()]),
        StripeObject::constructFrom(['id' => 'ch_hold', 'amount' => 25000, 'status' => 'succeeded', 'captured' => false, 'created' => $now]),
    ];

    expect(app(Reconcile::class)(CarbonImmutable::now()))->toBe([]);
});
