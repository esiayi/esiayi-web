<?php

use App\Domain\Accounts\Enums\DocumentType;
use App\Domain\Accounts\Enums\MemberRole;
use App\Domain\Accounts\Jobs\WarnExpiringDocuments;
use App\Domain\Accounts\Notifications\DocumentExpiring;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Jobs\SendReminders;
use App\Domain\Bookings\Notifications\BookingCancelled;
use App\Domain\Bookings\Notifications\BookingCancelledByCustomer;
use App\Domain\Bookings\Notifications\BookingReminder;
use App\Domain\Payments\Actions\PayDetailer;
use App\Domain\Payments\Enums\PaymentStatus;
use App\Models\User;
use App\Models\WaitlistEntry;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    atLondonTime('2027-03-01 08:00'); // the paid booking is at 10:00 the next day, 26 hours away
    Notification::fake();
});

it('refunds in full when the customer cancels more than 24 hours before', function () {
    [$booking, $stripe] = paidBooking();

    $this->actingAs($booking->customer)->post(route('bookings.cancel', $booking))
        ->assertSessionHas('status', fn ($s) => str_contains($s, '£60'));

    expect($booking->refresh()->status)->toBe(BookingStatus::Refunded)
        ->and($booking->payment->status)->toBe(PaymentStatus::Refunded);
    Notification::assertSentTo($booking->customer, BookingCancelled::class, fn ($n) => $n->byCustomer && $n->refundedPence === 6000);
    Notification::assertSentTo($booking->business->owners, BookingCancelledByCustomer::class);
});

it('refunds half for a late cancellation and pays the detailer their share of the rest', function () {
    [$booking, $stripe] = paidBooking();
    atLondonTime('2027-03-02 08:00');

    $this->actingAs($booking->customer)->post(route('bookings.cancel', $booking));

    expect($booking->refresh()->status)->toBe(BookingStatus::CancelledByCustomer)
        ->and($booking->payment->refunded_pence)->toBe(3000)
        ->and(PayDetailer::due()->count())->toBe(0);

    atLondonTime('2027-03-02 10:00');
    app(PayDetailer::class)(PayDetailer::due()->sole());

    expect($stripe->callsTo('createTransfer')[0]['params']['amount'])->toBe(2550)
        ->and($booking->refresh()->status)->toBe(BookingStatus::PaidOut);
});

it('explains the policy on the booking page', function () {
    [$booking] = paidBooking();

    $this->actingAs($booking->customer)->get(route('bookings.show', $booking))
        ->assertSee('Free to cancel until Mon 1 Mar, 10:00. After that you get 50% back.');
});

it("doesn't offer a free cancellation that has already run out", function () {
    [$booking] = paidBooking();
    atLondonTime('2027-03-01 12:00');

    $this->actingAs($booking->customer)->get(route('bookings.show', $booking))
        ->assertSee('It starts within 24 hours, so cancelling gets you 50% back.', false)
        ->assertDontSee('Free to cancel until');
});

it('reminds both sides the day before and two hours before, once each', function () {
    [$booking] = paidBooking();

    (new SendReminders)->handle(); // 26 hours out: nothing yet
    atLondonTime('2027-03-01 10:05');
    (new SendReminders)->handle();
    (new SendReminders)->handle();
    atLondonTime('2027-03-02 08:05');
    (new SendReminders)->handle();

    Notification::assertSentToTimes($booking->customer, BookingReminder::class, 2);
    Notification::assertSentToTimes($booking->business->owners()->first(), BookingReminder::class, 2);
    Notification::assertSentTo($booking->customer, BookingReminder::class, fn ($n) => $n->soon && ! $n->forDetailer);
});

it('skips the day-before reminder for jobs booked on the day', function () {
    atLondonTime('2027-03-01 18:00');
    [$booking] = paidBooking(); // booked 16 hours ahead

    (new SendReminders)->handle();

    Notification::assertNotSentTo($booking->customer, BookingReminder::class);
});

it('warns owners a month before their insurance runs out, once', function () {
    $business = bookableBusiness();
    $owner = User::factory()->detailer()->create();
    $business->addMember($owner, MemberRole::Owner);
    $business->documents()->update(['expires_at' => now()->addDays(20)]);

    (new WarnExpiringDocuments)->handle();
    (new WarnExpiringDocuments)->handle();

    Notification::assertSentToTimes($owner, DocumentExpiring::class, 1);
});

it('does not warn when a newer certificate is already uploaded', function () {
    $business = bookableBusiness();
    $owner = User::factory()->detailer()->create();
    $business->addMember($owner, MemberRole::Owner);
    $business->documents()->update(['expires_at' => now()->addDays(20)]);
    $business->documents()->create(['type' => DocumentType::PublicLiabilityInsurance, 'path' => 'new.pdf', 'original_name' => 'new.pdf', 'expires_at' => now()->addYear()]);

    (new WarnExpiringDocuments)->handle();

    Notification::assertNotSentTo($owner, DocumentExpiring::class);
});

it('offers a waitlist outside the launch areas', function () {
    config(['bookings.launch_areas' => ['SW', 'SE']]);
    Http::fake(['api.postcodes.io/*' => Http::response(['status' => 200, 'result' => ['latitude' => 53.48, 'longitude' => -2.24]])]);

    $this->get('/detailers?postcode=M1 1AA')->assertSeeText("We're not in M1 yet")->assertSeeText('SW and SE');
    $this->post('/waitlist', ['email' => 'Ada@Example.com', 'postcode' => 'm11aa'])->assertRedirect(route('home'));

    expect(WaitlistEntry::sole())->email->toBe('ada@example.com')->postcode->toBe('M1 1AA');
});
