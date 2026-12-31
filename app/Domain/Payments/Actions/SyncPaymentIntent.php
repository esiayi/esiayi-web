<?php

namespace App\Domain\Payments\Actions;

use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Bookings\Notifications\BookingConfirmed;
use App\Domain\Bookings\Notifications\LatePaymentRefunded;
use App\Domain\Bookings\Notifications\NewBooking;
use App\Domain\Payments\Enums\LedgerType;
use App\Domain\Payments\Enums\PaymentStatus;
use App\Domain\Payments\Models\LedgerEntry;
use App\Domain\Payments\Models\Payment;
use App\Domain\Payments\Support\Staff;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Stripe\PaymentIntent;

/**
 * Brings a booking in line with its PaymentIntent. Called by the webhook and by the page the customer
 * returns to, so a missed webhook never leaves a paid customer unconfirmed. Safe to run any number of times.
 */
final class SyncPaymentIntent
{
    public function __construct(private RefundPayment $refund, private SyncTopUpIntent $topUps) {}

    public function __invoke(PaymentIntent $intent): void
    {
        $payment = Payment::firstWhere('stripe_payment_intent_id', $intent->id);

        if ($payment === null) {
            ($this->topUps)($intent);

            return;
        }

        if ($intent->status !== PaymentIntent::STATUS_SUCCEEDED) {
            $payment->update(['failure_message' => $intent->last_payment_error?->message]);

            return;
        }

        $outcome = DB::transaction(function () use ($payment, $intent) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->first();

            if ($payment->status->isPaid()) {
                return null;
            }

            $booking = Booking::whereKey($payment->booking_id)->lockForUpdate()->first();
            $chargeId = is_string($intent->latest_charge) ? $intent->latest_charge : $intent->latest_charge?->id;

            $payment->update([
                'status' => PaymentStatus::Succeeded,
                'stripe_charge_id' => $chargeId,
                'paid_at' => now(),
                'failure_message' => null,
            ]);
            LedgerEntry::record($booking, LedgerType::Charge, $payment->amount_pence, $chargeId);

            // Still pending means nobody else could have taken the slot: the constraint keeps it until it expires.
            if ($booking->status === BookingStatus::PendingPayment) {
                $booking->moveTo(BookingStatus::Confirmed, note: 'Paid');
                // Paying says, in the customer's words on the pay screen, that they want the job on the date they chose.
                $booking->update(['confirmed_at' => now(), 'express_start_requested_at' => now()]);

                return ['confirmed', $booking];
            }

            return ['late', $booking];
        });

        if ($outcome === null) {
            return;
        }

        [$result, $booking] = $outcome;

        if ($result === 'confirmed') {
            $booking->customer->notify(new BookingConfirmed($booking));
            Notification::send($booking->business->owners, new NewBooking($booking));

            return;
        }

        ($this->refund)($booking, $booking->total_pence, 'Paid after the hold ran out');
        $booking->customer->notify(new LatePaymentRefunded($booking));
        Staff::alert("Late payment refunded for {$booking->reference}", [
            "The customer paid after the hold on {$booking->reference} ran out, so the payment was refunded in full automatically.",
        ]);
    }
}
