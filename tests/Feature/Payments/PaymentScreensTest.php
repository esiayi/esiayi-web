<?php

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Bookings\Actions\HoldSlot;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Notifications\BookingConfirmed;
use App\Domain\Payments\Enums\PaymentStatus;
use App\Filament\Partner\Pages\Payouts;
use App\Filament\Partner\Resources\Bookings\Pages\ListBookings as PartnerBookings;
use App\Filament\Resources\Bookings\Pages\ListBookings as AdminBookings;
use App\Livewire\PayForBooking;
use App\Models\User;
use App\Support\Format;
use Carbon\CarbonImmutable;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    atLondonTime('2027-03-01 08:00');
    Notification::fake();
});

function heldFor(User $customer)
{
    $business = bookableBusiness(['service_mode' => ServiceMode::Unit, 'unit_address' => '1 Unit Road'], ServiceMode::Unit);

    return app(HoldSlot::class)($customer, $business->services()->sole(), carFor($customer), ServiceMode::Unit, CarbonImmutable::parse('2027-03-02 10:00', 'Europe/London'));
}

it('shows the payment form for a held booking', function () {
    $stripe = fakeStripe();
    $customer = User::factory()->customer()->create();
    $booking = heldFor($customer);
    $this->actingAs($customer);

    Livewire::test(PayForBooking::class, ['booking' => $booking])
        ->assertSet('clientSecret', fn ($secret) => str_starts_with($secret, 'pi_'))
        ->assertSee('Pay £60 now')
        // The customer's own details, so Stripe doesn't guess the country or ask for them again.
        ->assertViewHas('billingDetails', fn (array $details) => $details['address']['country'] === 'GB' && $details['email'] === $customer->email);
    $this->get(route('bookings.show', $booking))->assertOk()->assertSeeText('Pay £60');
});

it('says so when payments are not set up', function () {
    config(['services.stripe.key' => null, 'services.stripe.secret' => null]);
    $customer = User::factory()->customer()->create();
    $this->actingAs($customer);

    Livewire::test(PayForBooking::class, ['booking' => heldFor($customer)])
        ->assertSet('clientSecret', null)
        ->assertSee("Online payment isn't switched on yet");
});

it('confirms the booking when the customer comes back from paying, without waiting for the webhook', function () {
    $stripe = fakeStripe();
    $customer = User::factory()->customer()->create();
    $booking = heldFor($customer);
    $this->actingAs($customer);
    Livewire::test(PayForBooking::class, ['booking' => $booking]);
    $stripe->succeed($booking->refresh()->payment->stripe_payment_intent_id);

    $this->get(route('bookings.return', $booking))
        ->assertRedirect(route('bookings.show', $booking))
        ->assertSessionHas('status', "You're booked. We've emailed you the details.");

    expect($booking->refresh()->status)->toBe(BookingStatus::Confirmed);
});

it('sends detailers to Stripe to connect payouts and checks when they come back', function () {
    $stripe = fakeStripe();
    $business = actingAsDetailer(['payouts_enabled' => false]);

    Livewire::test(Payouts::class)
        ->callAction('connect')
        ->assertRedirect("https://connect.stripe.test/setup/{$business->refresh()->stripe_account_id}");

    $stripe->onboard($business->stripe_account_id);
    $this->get(Payouts::getUrl(['stripe' => 'return'], tenant: $business))->assertOk();

    expect($business->refresh()->payouts_enabled)->toBeTrue();
});

it('lets a detailer cancel a confirmed booking with a full refund', function () {
    [$booking, $stripe] = paidBooking();
    $owner = $booking->business->owners()->first();
    $this->actingAs($owner);
    Filament::setCurrentPanel(Filament::getPanel('partner'));
    Filament::setTenant($booking->business);
    Filament::bootCurrentPanel();

    Livewire::test(PartnerBookings::class)
        ->callAction(TestAction::make('cancel')->table($booking), ['reason' => 'Van broke down'])
        ->assertHasNoActionErrors();

    expect($booking->refresh()->status)->toBe(BookingStatus::Refunded);
});

it('lets staff refund part of a booking', function () {
    [$booking] = paidBooking();
    actingAsStaff();

    Livewire::test(AdminBookings::class)
        ->callAction(TestAction::make('refund')->table($booking), ['amount_pence' => '12.50', 'reason' => 'Late arrival'])
        ->assertHasNoActionErrors();

    expect($booking->payment->refresh())
        ->refunded_pence->toBe(1250)
        ->status->toBe(PaymentStatus::PartiallyRefunded);
});

it('shows the unit address only once the booking is paid', function () {
    fakeStripe();
    $customer = User::factory()->customer()->create();
    $booking = heldFor($customer);
    $this->actingAs($customer);

    $this->get(route('bookings.show', $booking))->assertDontSee('1 Unit Road')->assertSee("You'll see the unit's full address once you've paid", false);

    [$paid] = paidBooking();
    $this->actingAs($paid->customer)->get(route('bookings.show', $paid))->assertSee('1 Unit Road');
});

it("doesn't let Stripe's test-mode advice turn a successful call into an error", function () {
    // stripe-php raises Stripe's advice headers as PHP warnings unless this is set.
    expect(getenv('STRIPE_SUPPRESS_NOTICES'))->toBe('true');
});

it('lays the payment beside a summary of the booking, with no Link save box', function () {
    fakeStripe();
    $customer = User::factory()->customer()->create();
    $booking = heldFor($customer);

    $this->actingAs($customer)->get(route('bookings.show', $booking))
        ->assertSeeInOrder(['Pay '.Format::money($booking->total_pence), 'Your booking', 'Total', 'Free to cancel until'], false)
        ->assertSee("wallets: { link: 'never' }", false)
        ->assertSee('Change my mind and free this time')
        ->assertSee('Free up this time?');
});

it('offers the detailer\'s other services once a booking is paid', function () {
    [$booking] = paidBooking();
    $other = $booking->business->services()->create(['name' => 'Interior deep clean', 'is_active' => true, 'mode' => $booking->service->mode, 'service_category_id' => $booking->service->service_category_id]);
    $other->prices()->create(['size_class' => $booking->size_class, 'price_pence' => 7000, 'duration_min' => 120]);

    $this->actingAs($booking->customer)->get(route('bookings.show', $booking))
        ->assertSee('More from '.$booking->business->name)
        ->assertSee('Interior deep clean')
        ->assertSee(route('book', [$booking->business, $other]))
        ->assertSee('Find another detailer');
});

it('asks for an express request before paying for a job inside the 14-day cancellation period, and records it', function () {
    fakeStripe();
    $customer = User::factory()->customer()->create();
    $booking = heldFor($customer);

    $this->actingAs($customer)->get(route('bookings.show', $booking))
        ->assertSee('inside my 14-day period to cancel')
        ->assertSee('Pay '.Format::money($booking->total_pence).' now');

    Livewire::test(PayForBooking::class, ['booking' => $booking])->call('requestEarlyStart');

    expect($booking->refresh()->express_start_requested_at)->not->toBeNull();
});

it('does not ask for an express request when the job is more than 14 days away', function () {
    fakeStripe();
    $customer = User::factory()->customer()->create();
    $business = bookableBusiness(['service_mode' => ServiceMode::Unit, 'unit_address' => '1 Unit Road'], ServiceMode::Unit);
    $booking = app(HoldSlot::class)($customer, $business->services()->sole(), carFor($customer), ServiceMode::Unit, CarbonImmutable::parse('2027-03-25 10:00', 'Europe/London'));

    $this->actingAs($customer)->get(route('bookings.show', $booking))->assertDontSee('inside my 14-day period to cancel');
});

it('says in the confirmation that ESIAYI took the money as the detailer\'s agent', function () {
    [$booking] = paidBooking();
    $booking->business->update(['vat_number' => 'GB123456789']);

    $mail = (new BookingConfirmed($booking->refresh()))->toMail($booking->customer);

    expect(implode(' ', $mail->introLines))->toContain('to ESIAYI as agent for '.$booking->business->name.' (VAT number GB123456789)');
});
