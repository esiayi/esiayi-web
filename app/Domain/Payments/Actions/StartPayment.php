<?php

namespace App\Domain\Payments\Actions;

use App\Domain\Bookings\Exceptions\BookingNotAllowed;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Payments\Enums\PaymentStatus;
use App\Domain\Payments\Models\Payment;
use App\Domain\Payments\Stripe\StripeGateway;
use Stripe\PaymentIntent;

/** Creates the booking's PaymentIntent on ESIAYI's account, or picks up the one already started. */
final class StartPayment
{
    public function __construct(private StripeGateway $stripe) {}

    public function __invoke(Booking $booking): PaymentIntent
    {
        if (! $booking->isHeld()) {
            throw new BookingNotAllowed('This time is no longer held. Pick a new one.');
        }

        if ($payment = $booking->payment) {
            return $this->stripe->retrievePaymentIntent($payment->stripe_payment_intent_id);
        }

        $intent = $this->stripe->createPaymentIntent([
            'amount' => $booking->total_pence,
            'currency' => config('payments.currency'),
            'automatic_payment_methods' => ['enabled' => true],
            'description' => "ESIAYI booking {$booking->reference}",
            'transfer_group' => $booking->reference,
            'metadata' => ['booking_id' => $booking->id, 'reference' => $booking->reference],
        ], "booking-{$booking->id}-payment");

        Payment::firstOrCreate(['booking_id' => $booking->id], [
            'stripe_payment_intent_id' => $intent->id,
            'amount_pence' => $booking->total_pence,
            'status' => PaymentStatus::Pending,
        ]);

        return $intent;
    }
}
