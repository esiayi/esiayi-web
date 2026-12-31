<?php

namespace App\Domain\Payments\Actions;

use App\Domain\Bookings\Enums\TopUpStatus;
use App\Domain\Bookings\Exceptions\BookingNotAllowed;
use App\Domain\Bookings\Models\SizeTopUp;
use App\Domain\Payments\Stripe\StripeGateway;
use App\Domain\Payments\Support\IdempotencyKey;
use Stripe\PaymentIntent;

/** The PaymentIntent for a size difference, created the first time the customer opens it. */
final class StartTopUpPayment
{
    public function __construct(private StripeGateway $stripe) {}

    public function __invoke(SizeTopUp $topUp): PaymentIntent
    {
        if ($topUp->status !== TopUpStatus::Pending) {
            throw new BookingNotAllowed('There is nothing left to pay for this booking.');
        }

        if ($topUp->stripe_payment_intent_id) {
            return $this->stripe->retrievePaymentIntent($topUp->stripe_payment_intent_id);
        }

        $booking = $topUp->booking;
        $intent = $this->stripe->createPaymentIntent([
            'amount' => $topUp->amount_pence,
            'currency' => config('payments.currency'),
            'automatic_payment_methods' => ['enabled' => true],
            'description' => "Size difference for ESIAYI booking {$booking->reference}",
            'transfer_group' => $booking->reference,
            'metadata' => ['booking_id' => $booking->id, 'reference' => $booking->reference, 'size_top_up_id' => $topUp->id],
        ], IdempotencyKey::for($topUp, 'size-top-up'));

        $topUp->update(['stripe_payment_intent_id' => $intent->id]);

        return $intent;
    }
}
