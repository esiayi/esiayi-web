<?php

use App\Domain\Accounts\Enums\MemberRole;
use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Bookings\Actions\HoldSlot;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Exceptions\BookingNotAllowed;
use App\Domain\Bookings\Notifications\BookingConfirmed;
use App\Domain\Bookings\Notifications\LatePaymentRefunded;
use App\Domain\Bookings\Notifications\NewBooking;
use App\Domain\Payments\Actions\StartPayment;
use App\Domain\Payments\Actions\SyncPaymentIntent;
use App\Domain\Payments\Enums\LedgerType;
use App\Domain\Payments\Enums\PaymentStatus;
use App\Domain\Payments\Models\LedgerEntry;
use App\Domain\Payments\Notifications\StaffAlert;
use App\Domain\Payments\Support\IdempotencyKey;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Stripe\PaymentIntent;

beforeEach(function () {
    atLondonTime('2027-03-01 08:00');
    Notification::fake();
    $this->stripe = fakeStripe();
    $this->business = bookableBusiness(['service_mode' => ServiceMode::Unit, 'unit_address' => '1 Unit Road', 'coverage_miles' => null], ServiceMode::Unit);
    $this->owner = User::factory()->detailer()->create();
    $this->business->addMember($this->owner, MemberRole::Owner);
    $this->customer = User::factory()->customer()->create();
    $this->booking = app(HoldSlot::class)($this->customer, $this->business->services()->sole(), carFor($this->customer), ServiceMode::Unit, CarbonImmutable::parse('2027-03-02 10:00', 'Europe/London'));
});

it('fixes the fee and the detailer share when the slot is held', function () {
    expect($this->booking)
        ->total_pence->toBe(6000)
        ->fee_pence->toBe(900)
        ->detailer_share_pence->toBe(5100);
});

it('starts one payment per booking on ESIAYI\'s account', function () {
    $intent = app(StartPayment::class)($this->booking);
    $again = app(StartPayment::class)($this->booking->refresh());

    $create = $this->stripe->callsTo('createPaymentIntent');
    expect($again->id)->toBe($intent->id)
        ->and($create)->toHaveCount(1)
        ->and($create[0]['key'])->toBe(IdempotencyKey::for($this->booking, 'booking-payment'))
        ->and($create[0]['params'])->toMatchArray(['amount' => 6000, 'currency' => 'gbp', 'transfer_group' => $this->booking->reference])
        ->and($this->booking->payment->status)->toBe(PaymentStatus::Pending);
});

it('will not take payment once the hold has run out', function () {
    $this->travel(16)->minutes();

    app(StartPayment::class)($this->booking);
})->throws(BookingNotAllowed::class);

it('confirms the booking when Stripe says the money arrived, once', function () {
    $intent = app(StartPayment::class)($this->booking);
    $paid = $this->stripe->succeed($intent->id);

    app(SyncPaymentIntent::class)($paid);
    app(SyncPaymentIntent::class)($paid);

    $booking = $this->booking->refresh();
    expect($booking->status)->toBe(BookingStatus::Confirmed)
        ->and($booking->confirmed_at)->not->toBeNull()
        ->and($booking->payment->status)->toBe(PaymentStatus::Succeeded)
        ->and($booking->payment->stripe_charge_id)->toBe($paid->latest_charge)
        ->and(LedgerEntry::where('type', LedgerType::Charge)->pluck('amount_pence')->all())->toBe([6000])
        ->and($booking->events()->where('to_status', BookingStatus::Confirmed)->count())->toBe(1);
    Notification::assertSentToTimes($this->customer, BookingConfirmed::class, 1);
    Notification::assertSentTo($this->owner, NewBooking::class);
});

it('keeps the hold when a card is declined', function () {
    $intent = app(StartPayment::class)($this->booking);
    $declined = PaymentIntent::constructFrom([...$intent->toArray(), 'status' => 'requires_payment_method', 'last_payment_error' => ['message' => 'Your card was declined.']]);

    app(SyncPaymentIntent::class)($declined);

    expect($this->booking->refresh()->status)->toBe(BookingStatus::PendingPayment)
        ->and($this->booking->payment->failure_message)->toBe('Your card was declined.');
});

it('refunds in full when the money arrives after the hold was let go', function () {
    User::factory()->staff()->create();
    $intent = app(StartPayment::class)($this->booking);
    $this->travel(16)->minutes();
    $this->artisan('bookings:expire-holds');

    app(SyncPaymentIntent::class)($this->stripe->succeed($intent->id));

    $booking = $this->booking->refresh();
    expect($booking->status)->toBe(BookingStatus::Expired)
        ->and($booking->payment->status)->toBe(PaymentStatus::Refunded)
        ->and($this->stripe->callsTo('createRefund')[0]['params']['amount'])->toBe(6000);
    Notification::assertSentTo($this->customer, LatePaymentRefunded::class);
    Notification::assertSentTo(User::where('role', 'staff')->get(), StaffAlert::class);
});
