<?php

namespace App\Domain\Payments\Jobs;

use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Payments\Actions\ConnectPayouts;
use App\Domain\Payments\Actions\SyncPaymentIntent;
use App\Domain\Payments\Enums\LedgerType;
use App\Domain\Payments\Enums\PaymentStatus;
use App\Domain\Payments\Models\LedgerEntry;
use App\Domain\Payments\Models\Payment;
use App\Domain\Payments\Models\StripeEvent;
use App\Domain\Payments\Support\Staff;
use App\Support\Format;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Stripe\Account;
use Stripe\Event;
use Stripe\PaymentIntent;

/** Does the work for a stored Stripe webhook event. Retries are safe: every handler is idempotent. */
class HandleStripeEvent implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public array $backoff = [10, 60, 300, 900];

    public function __construct(public string $eventId) {}

    public function handle(SyncPaymentIntent $syncPayment, ConnectPayouts $connect): void
    {
        $stored = StripeEvent::find($this->eventId);

        if ($stored === null || $stored->processed_at !== null) {
            return;
        }

        $event = Event::constructFrom($stored->payload);
        $object = $event->data->object;

        match ($event->type) {
            'payment_intent.succeeded', 'payment_intent.payment_failed' => $syncPayment(PaymentIntent::constructFrom($object->toArray())),
            'account.updated' => $this->accountUpdated(Account::constructFrom($object->toArray()), $connect),
            'charge.refunded' => $this->chargeRefunded($object),
            'charge.dispute.created' => $this->disputeOpened($object),
            'charge.dispute.closed' => $this->disputeClosed($object),
            default => null,
        };

        $stored->update(['processed_at' => now()]);
    }

    private function accountUpdated(Account $account, ConnectPayouts $connect): void
    {
        $business = DetailerBusiness::firstWhere('stripe_account_id', $account->id);

        if ($business) {
            $connect->sync($business, $account);
        }
    }

    /** Refunds made in the Stripe dashboard rather than through the app still reach the ledger. */
    private function chargeRefunded($charge): void
    {
        $payment = Payment::with('booking')->firstWhere('stripe_charge_id', $charge->id);

        if ($payment === null) {
            return;
        }

        DB::transaction(function () use ($payment, $charge) {
            $payment = Payment::whereKey($payment->id)->lockForUpdate()->first();

            foreach ($charge->refunds->data ?? [] as $stripeRefund) {
                if ($payment->refunds()->where('stripe_refund_id', $stripeRefund->id)->exists()) {
                    continue;
                }
                $payment->refunds()->create(['stripe_refund_id' => $stripeRefund->id, 'amount_pence' => $stripeRefund->amount, 'reason' => 'Refunded in Stripe']);
                LedgerEntry::record($payment->booking, LedgerType::Refund, $stripeRefund->amount, $stripeRefund->id);
            }

            $payment->refunded_pence = min($payment->amount_pence, (int) $charge->amount_refunded);
            $payment->status = $payment->refunded_pence >= $payment->amount_pence ? PaymentStatus::Refunded : PaymentStatus::PartiallyRefunded;
            $payment->save();
        });
    }

    private function disputeOpened($dispute): void
    {
        $payment = Payment::with('booking')->firstWhere('stripe_charge_id', $dispute->charge);

        if ($payment === null) {
            return;
        }

        $payment->update(['disputed_at' => now()]);
        Staff::alert("Card dispute on {$payment->booking->reference}", [
            'The customer has disputed '.Format::money((int) $dispute->amount).' with their bank. The detailer\'s payout is on hold.',
            'Answer it in the Stripe dashboard before the deadline.',
        ]);
    }

    private function disputeClosed($dispute): void
    {
        $payment = Payment::firstWhere('stripe_charge_id', $dispute->charge);

        if ($payment && $dispute->status === 'won') {
            $payment->update(['disputed_at' => null]);
        }
    }
}
