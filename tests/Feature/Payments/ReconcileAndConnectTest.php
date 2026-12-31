<?php

use App\Domain\Accounts\Enums\MemberRole;
use App\Domain\Payments\Actions\ConnectPayouts;
use App\Domain\Payments\Actions\Reconcile;
use App\Domain\Payments\Notifications\StaffAlert;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Notification;
use Stripe\StripeObject;

beforeEach(function () {
    atLondonTime('2027-03-01 08:00');
    Notification::fake();
    User::factory()->staff()->create();
});

function stripeCharge(string $id, int $amount): StripeObject
{
    return StripeObject::constructFrom(['id' => $id, 'amount' => $amount, 'status' => 'succeeded', 'created' => now()->getTimestamp()]);
}

it('is quiet when the ledger matches Stripe', function () {
    [$booking, $stripe] = paidBooking();
    $stripe->listed['charges'] = [stripeCharge($booking->payment->stripe_charge_id, 6000)];

    expect(app(Reconcile::class)(CarbonImmutable::now()))->toBe([]);
    Notification::assertSentTimes(StaffAlert::class, 0);
});

it('tells staff about money on one side only or with different amounts', function () {
    [$booking, $stripe] = paidBooking();
    [$other] = paidBooking();
    $stripe->listed['charges'] = [
        stripeCharge($booking->payment->stripe_charge_id, 5000),
        stripeCharge('ch_unknown', 1200),
    ];

    $problems = app(Reconcile::class)(CarbonImmutable::now());

    expect($problems)->toHaveCount(3)
        ->and(implode("\n", $problems))
        ->toContain('is 6000p in the ledger and 5000p in Stripe')
        ->toContain('Stripe has charge ch_unknown')
        ->toContain("The ledger has charge {$other->payment->stripe_charge_id}");
    Notification::assertSentTo(User::where('role', 'staff')->get(), StaffAlert::class);
});

it('creates one Stripe account per detailer and sends them to Stripe to finish', function () {
    $stripe = fakeStripe();
    $business = bookableBusiness(['payouts_enabled' => false]);
    $business->addMember(User::factory()->detailer()->create(['email' => 'owner@example.com']), MemberRole::Owner);

    $url = app(ConnectPayouts::class)->onboardingUrl($business, 'https://esiayi.test/back', 'https://esiayi.test/again');
    app(ConnectPayouts::class)->onboardingUrl($business->refresh(), 'https://esiayi.test/back', 'https://esiayi.test/again');

    $created = $stripe->callsTo('createAccount');
    expect($created)->toHaveCount(1)
        ->and($created[0]['params'])->toMatchArray(['country' => 'GB', 'email' => 'owner@example.com'])
        ->and($created[0]['params']['controller']['losses']['payments'])->toBe('application')
        ->and($url)->toBe("https://connect.stripe.test/setup/{$business->stripe_account_id}");
});

it('gives a business that reuses an id after a database reset its own Stripe account', function () {
    $stripe = fakeStripe();
    $business = bookableBusiness(['payouts_enabled' => false]);
    app(ConnectPayouts::class)->onboardingUrl($business, 'https://esiayi.test/back', 'https://esiayi.test/again');
    $first = $business->refresh()->stripe_account_id;

    $this->travel(1)->hours();
    $business->forceFill(['stripe_account_id' => null, 'created_at' => now()])->save();
    app(ConnectPayouts::class)->onboardingUrl($business, 'https://esiayi.test/back', 'https://esiayi.test/again');

    expect($stripe->callsTo('createAccount'))->toHaveCount(2)
        ->and($business->refresh()->stripe_account_id)->not->toBe($first);
});

it('turns payouts on only when Stripe can send the detailer money', function () {
    $stripe = fakeStripe();
    $business = bookableBusiness(['payouts_enabled' => false]);
    app(ConnectPayouts::class)->onboardingUrl($business, 'https://esiayi.test/back', 'https://esiayi.test/again');

    app(ConnectPayouts::class)->sync($business->refresh());
    expect($business->payouts_enabled)->toBeFalse();

    $stripe->onboard($business->stripe_account_id);
    app(ConnectPayouts::class)->sync($business);
    expect($business->payouts_enabled)->toBeTrue();
});
