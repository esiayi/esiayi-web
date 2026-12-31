<?php

namespace App\Domain\Bookings\Actions;

use App\Domain\Bookings\Enums\TopUpStatus;
use App\Domain\Bookings\Models\SizeTopUp;
use App\Domain\Payments\Stripe\StripeGateway;
use Illuminate\Support\Facades\DB;
use Stripe\Exception\ApiErrorException;

/** The detailer does the job at the booked price after all, so the customer has nothing more to pay. */
final class WaiveSizeTopUp
{
    public function __construct(private StripeGateway $stripe) {}

    public function __invoke(SizeTopUp $topUp): void
    {
        $waived = DB::transaction(function () use ($topUp) {
            $topUp = SizeTopUp::whereKey($topUp->id)->lockForUpdate()->first();

            if ($topUp->status !== TopUpStatus::Pending) {
                return null;
            }

            $topUp->update(['status' => TopUpStatus::Waived, 'waived_at' => now()]);

            return $topUp;
        });

        if ($waived?->stripe_payment_intent_id) {
            try {
                $this->stripe->cancelPaymentIntent($waived->stripe_payment_intent_id);
            } catch (ApiErrorException $e) {
                // Paid a moment before it was waived: the payment is still recorded and the detailer gets their share.
                report($e);
            }
        }
    }
}
