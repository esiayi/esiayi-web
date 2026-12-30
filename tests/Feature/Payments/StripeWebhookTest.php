<?php

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Bookings\Actions\HoldSlot;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Payments\Actions\StartPayment;
use App\Domain\Payments\Enums\PaymentStatus;
use App\Domain\Payments\Jobs\HandleStripeEvent;
use App\Domain\Payments\Models\StripeEvent;
use App\Domain\Payments\Notifications\StaffAlert;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    atLondonTime('2027-03-01 08:00');
    Notification::fake();
});

function postEvent(array $event, string $signature = 'valid')
{
    return test()->call('POST', '/stripe/webhook', [], [], [], ['HTTP_STRIPE_SIGNATURE' => $signature, 'CONTENT_TYPE' => 'application/json'], json_encode($event));
}

function stripeEvent(string $type, array $object, string $id = 'evt_1'): array
{
    return ['id' => $id, 'object' => 'event', 'type' => $type, 'data' => ['object' => $object]];
}

it('rejects calls that are not signed by Stripe', function () {
    fakeStripe();

    postEvent(stripeEvent('payment_intent.succeeded', ['id' => 'pi_x']), signature: 'forged')->assertStatus(400);

    expect(StripeEvent::count())->toBe(0);
});

it('stores each event once and handles it on the queue', function () {
    fakeStripe();
    Queue::fake([HandleStripeEvent::class]);

    postEvent(stripeEvent('customer.created', ['id' => 'cus_1']))->assertNoContent();
    postEvent(stripeEvent('customer.created', ['id' => 'cus_1']))->assertNoContent();

    expect(StripeEvent::count())->toBe(1);
    Queue::assertPushed(HandleStripeEvent::class, 1);
});

it('confirms a booking from a payment_intent.succeeded event', function () {
    $stripe = fakeStripe();
    $business = bookableBusiness(['service_mode' => ServiceMode::Unit, 'unit_address' => '1 Unit Road'], ServiceMode::Unit);
    $customer = User::factory()->customer()->create();
    $booking = app(HoldSlot::class)($customer, $business->services()->sole(), carFor($customer), ServiceMode::Unit, CarbonImmutable::parse('2027-03-02 10:00', 'Europe/London'));
    $intent = app(StartPayment::class)($booking);

    postEvent(stripeEvent('payment_intent.succeeded', $stripe->succeed($intent->id)->toArray()))->assertNoContent();

    expect($booking->refresh()->status)->toBe(BookingStatus::Confirmed)
        ->and(StripeEvent::sole()->processed_at)->not->toBeNull();
});

it('turns payouts on when Stripe finishes checking a detailer', function () {
    $stripe = fakeStripe();
    $business = bookableBusiness(['payouts_enabled' => false, 'stripe_account_id' => 'acct_new']);
    $stripe->accounts['acct_new'] = $stripe->onboard('acct_new');

    postEvent(stripeEvent('account.updated', $stripe->accounts['acct_new']->toArray()));

    expect($business->refresh()->payouts_enabled)->toBeTrue();
});

it('holds the payout and tells staff when a customer disputes the charge', function () {
    User::factory()->staff()->create();
    [$booking] = paidBooking();

    postEvent(stripeEvent('charge.dispute.created', ['id' => 'dp_1', 'object' => 'dispute', 'charge' => $booking->payment->stripe_charge_id, 'amount' => 6000]));

    expect($booking->payment->refresh()->disputed_at)->not->toBeNull();
    Notification::assertSentTo(User::where('role', 'staff')->get(), StaffAlert::class);
});

it('records refunds made in the Stripe dashboard', function () {
    [$booking] = paidBooking();

    postEvent(stripeEvent('charge.refunded', [
        'id' => $booking->payment->stripe_charge_id, 'object' => 'charge', 'amount_refunded' => 1500,
        'refunds' => ['object' => 'list', 'data' => [['id' => 're_dash', 'object' => 'refund', 'amount' => 1500]]],
    ]));

    expect($booking->payment->refresh())
        ->status->toBe(PaymentStatus::PartiallyRefunded)
        ->refunded_pence->toBe(1500)
        ->and($booking->payment->refunds()->sole()->reason)->toBe('Refunded in Stripe');
});
