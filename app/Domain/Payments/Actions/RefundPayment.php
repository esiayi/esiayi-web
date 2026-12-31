<?php

namespace App\Domain\Payments\Actions;

use App\Domain\Bookings\Models\Booking;
use App\Domain\Payments\Enums\LedgerType;
use App\Domain\Payments\Enums\PaymentStatus;
use App\Domain\Payments\Models\LedgerEntry;
use App\Domain\Payments\Models\Payment;
use App\Domain\Payments\Models\Payout;
use App\Domain\Payments\Models\Refund;
use App\Domain\Payments\Stripe\StripeGateway;
use App\Domain\Payments\Support\IdempotencyKey;
use App\Models\User;
use App\Support\Format;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Gives money back to the customer. If the detailer has already been paid, takes back their share of the refund.
 * Idempotency keys come from the payment's state, so a retry after a crash can't refund twice.
 */
final class RefundPayment
{
    public function __construct(private StripeGateway $stripe) {}

    public function __invoke(Booking $booking, int $amountPence, string $reason, ?User $actor = null): Refund
    {
        return DB::transaction(function () use ($booking, $amountPence, $reason, $actor) {
            $payment = Payment::whereKey($booking->payment?->id)->lockForUpdate()->first();

            if ($payment === null || ! $payment->status->isPaid()) {
                throw new DomainException('There is no payment to refund.');
            }

            if ($amountPence < 1 || $amountPence > $payment->refundablePence()) {
                throw new DomainException('Refund between £0.01 and '.Format::money($payment->refundablePence()).'.');
            }

            $key = IdempotencyKey::for($payment, 'refund', $payment->refunded_pence, $amountPence);

            $stripeRefund = $this->stripe->createRefund([
                'payment_intent' => $payment->stripe_payment_intent_id,
                'amount' => $amountPence,
                'metadata' => ['booking_id' => $booking->id, 'reference' => $booking->reference],
            ], $key);

            $refund = $payment->refunds()->create([
                'stripe_refund_id' => $stripeRefund->id,
                'amount_pence' => $amountPence,
                'reason' => $reason,
                'requested_by' => $actor?->id,
            ]);
            LedgerEntry::record($booking, LedgerType::Refund, $amountPence, $stripeRefund->id);

            $payment->refunded_pence += $amountPence;
            $payment->status = $payment->refunded_pence === $payment->amount_pence ? PaymentStatus::Refunded : PaymentStatus::PartiallyRefunded;
            $payment->save();

            $this->reverseDetailerShare($booking, $refund, $key);

            return $refund;
        });
    }

    private function reverseDetailerShare(Booking $booking, Refund $refund, string $key): void
    {
        $payout = Payout::where('booking_id', $booking->id)->lockForUpdate()->first();

        if ($payout === null) {
            return;
        }

        $share = intdiv($refund->amount_pence * $booking->detailer_share_pence, max(1, $booking->total_pence));
        $amount = min($share, $payout->amount_pence - $payout->reversed_pence);

        if ($amount < 1) {
            return;
        }

        $reversal = $this->stripe->createTransferReversal($payout->stripe_transfer_id, [
            'amount' => $amount,
            'metadata' => ['booking_id' => $booking->id, 'refund_id' => $refund->stripe_refund_id],
        ], "reversal-{$key}");

        $refund->update(['stripe_reversal_id' => $reversal->id, 'reversed_pence' => $amount]);
        $payout->increment('reversed_pence', $amount);
        LedgerEntry::record($booking, LedgerType::TransferReversal, $amount, $reversal->id);
    }
}
