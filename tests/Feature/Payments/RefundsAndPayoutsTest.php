<?php

use App\Domain\Bookings\Actions\CancelBooking;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Notifications\BookingCancelled;
use App\Domain\Payments\Actions\PayDetailer;
use App\Domain\Payments\Actions\RefundPayment;
use App\Domain\Payments\Enums\LedgerType;
use App\Domain\Payments\Enums\PaymentStatus;
use App\Domain\Payments\Jobs\PayDetailers;
use App\Domain\Payments\Models\LedgerEntry;
use App\Domain\Payments\Notifications\PayoutSent;
use App\Domain\Payments\Notifications\StaffAlert;
use App\Domain\Payments\Support\IdempotencyKey;
use App\Models\User;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    atLondonTime('2027-03-01 08:00');
    Notification::fake();
    User::factory()->staff()->create();
});

function completeJob($booking, int $hoursAgo = 49): void
{
    $booking->moveTo(BookingStatus::InProgress);
    $booking->moveTo(BookingStatus::Completed);
    $booking->update(['completed_at' => now()->subHours($hoursAgo)]);
}

it('refunds part of a payment before the detailer is paid', function () {
    [$booking, $stripe] = paidBooking();

    app(RefundPayment::class)($booking, 2000, 'Missed a spot');

    $call = $stripe->callsTo('createRefund')[0];
    expect($call['params'])->toMatchArray(['amount' => 2000, 'payment_intent' => $booking->payment->stripe_payment_intent_id])
        ->and($call['key'])->toBe(IdempotencyKey::for($booking->payment, 'refund', 0, 2000))
        ->and($booking->payment->refresh())->status->toBe(PaymentStatus::PartiallyRefunded)->refunded_pence->toBe(2000)
        ->and(LedgerEntry::where('type', LedgerType::Refund)->sum('amount_pence'))->toBe(2000)
        ->and($stripe->callsTo('createTransferReversal'))->toBe([]);
});

it('never refunds more than was paid', function () {
    [$booking] = paidBooking();
    app(RefundPayment::class)($booking, 5000, 'Goodwill');

    app(RefundPayment::class)($booking->refresh(), 1001, 'Again');
})->throws(DomainException::class);

it('pays the detailer their share 48 hours after the job, once', function () {
    [$booking, $stripe] = paidBooking();
    completeJob($booking);

    (new PayDetailers)->handle(app(PayDetailer::class), $stripe);
    (new PayDetailers)->handle(app(PayDetailer::class), $stripe);

    $transfers = $stripe->callsTo('createTransfer');
    expect($transfers)->toHaveCount(1)
        ->and($transfers[0]['key'])->toBe(IdempotencyKey::for($booking, 'payout'))
        ->and($transfers[0]['params'])->toMatchArray([
            'amount' => 5100,
            'destination' => $booking->business->stripe_account_id,
            'source_transaction' => $booking->payment->stripe_charge_id,
            'transfer_group' => $booking->reference,
        ])
        ->and($booking->refresh()->status)->toBe(BookingStatus::PaidOut)
        ->and(LedgerEntry::where('type', LedgerType::Transfer)->sum('amount_pence'))->toBe(5100);
    Notification::assertSentTo($booking->business->owners, PayoutSent::class);
});

it('waits out the 48 hours, disputes and missing payout details', function () {
    [$recent] = paidBooking();
    completeJob($recent, hoursAgo: 47);
    [$disputed] = paidBooking();
    completeJob($disputed);
    $disputed->payment->update(['disputed_at' => now()]);
    [$unconnected] = paidBooking(['stripe_account_id' => null]);
    completeJob($unconnected);
    [$due] = paidBooking(['stripe_account_id' => 'acct_other']);
    completeJob($due);

    expect(PayDetailer::due()->pluck('id')->all())->toBe([$due->id]);
});

it('pays the detailer less when part of the job was refunded', function () {
    [$booking, $stripe] = paidBooking();
    app(RefundPayment::class)($booking, 3000, 'Half refund');
    completeJob($booking->refresh());

    app(PayDetailer::class)($booking);

    expect($stripe->callsTo('createTransfer')[0]['params']['amount'])->toBe(2550);
});

it('takes back the detailer\'s share of a refund made after they were paid', function () {
    [$booking, $stripe] = paidBooking();
    completeJob($booking);
    $payout = app(PayDetailer::class)($booking);

    app(RefundPayment::class)($booking->refresh(), 3000, 'Damage claim');

    $reversal = $stripe->callsTo('createTransferReversal')[0];
    expect($reversal['params'])->toMatchArray(['transfer' => $payout->stripe_transfer_id, 'amount' => 2550])
        ->and($payout->refresh()->reversed_pence)->toBe(2550)
        ->and(LedgerEntry::where('type', LedgerType::TransferReversal)->sum('amount_pence'))->toBe(2550);
});

it('refunds the customer in full when the detailer cancels', function () {
    [$booking, $stripe] = paidBooking();
    $owner = $booking->business->owners()->first();

    app(CancelBooking::class)($booking, BookingStatus::CancelledByDetailer, $owner, 'Van broke down');

    expect($booking->refresh()->status)->toBe(BookingStatus::Refunded)
        ->and($booking->payment->status)->toBe(PaymentStatus::Refunded)
        ->and($stripe->callsTo('createRefund')[0]['params']['amount'])->toBe(6000);
    Notification::assertSentTo($booking->customer, BookingCancelled::class, fn ($n) => $n->refundedPence === 6000);
    Notification::assertSentTo(User::where('role', 'staff')->get(), StaffAlert::class);
});
