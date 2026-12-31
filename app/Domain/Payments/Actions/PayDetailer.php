<?php

namespace App\Domain\Payments\Actions;

use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Enums\TopUpStatus;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Payments\Enums\LedgerType;
use App\Domain\Payments\Models\LedgerEntry;
use App\Domain\Payments\Models\Payout;
use App\Domain\Payments\Notifications\PayoutSent;
use App\Domain\Payments\Stripe\StripeGateway;
use App\Domain\Payments\Support\IdempotencyKey;
use App\Support\Format;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;

/** Sends the detailer their share of a finished job, less their share of any refund. */
final class PayDetailer
{
    public function __construct(private StripeGateway $stripe) {}

    /**
     * Completed jobs past the problem window with no open problem, and late cancellations once their time has passed.
     * Paid for, not disputed, and with payouts connected.
     */
    public static function due(): Builder
    {
        return Booking::query()
            ->where(fn (Builder $q) => $q
                ->where(fn (Builder $q) => $q
                    ->where('status', BookingStatus::Completed)
                    ->where('completed_at', '<=', now()->subHours(config('payments.payout_delay_hours')))
                    ->whereDoesntHave('issues', fn (Builder $q) => $q->where('status', 'open')))
                ->orWhere(fn (Builder $q) => $q
                    ->where('status', BookingStatus::CancelledByCustomer)
                    ->where('starts_at', '<=', now())))
            ->whereDoesntHave('payout')
            ->whereHas('payment', fn (Builder $q) => $q->whereNotNull('stripe_charge_id')->whereNull('disputed_at'))
            ->whereHas('business', fn (Builder $q) => $q->whereNotNull('stripe_account_id')->where('payouts_enabled', true));
    }

    public function __invoke(Booking $booking): ?Payout
    {
        $payout = DB::transaction(function () use ($booking) {
            $booking = Booking::whereKey($booking->id)->lockForUpdate()->with(['payment', 'business'])->first();

            if (! in_array($booking->status, [BookingStatus::Completed, BookingStatus::CancelledByCustomer], true) || $booking->payout()->exists()) {
                return null;
            }

            $payment = $booking->payment;
            $kept = $payment->amount_pence - $payment->refunded_pence;
            $amount = intdiv($booking->detailer_share_pence * $kept, max(1, $payment->amount_pence));

            if ($amount < 1) {
                return null;
            }

            $transfer = $this->stripe->createTransfer([
                'amount' => $amount,
                'currency' => config('payments.currency'),
                'destination' => $booking->business->stripe_account_id,
                'source_transaction' => $payment->stripe_charge_id,
                'transfer_group' => $booking->reference,
                'metadata' => ['booking_id' => $booking->id, 'reference' => $booking->reference],
            ], IdempotencyKey::for($booking, 'payout'));

            $payout = Payout::create([
                'booking_id' => $booking->id,
                'detailer_business_id' => $booking->detailer_business_id,
                'stripe_transfer_id' => $transfer->id,
                'amount_pence' => $amount,
            ]);
            LedgerEntry::record($booking, LedgerType::Transfer, $amount, $transfer->id);

            // A paid size difference goes over as its own transfer, funded by its own charge.
            foreach ($booking->topUps()->where('status', TopUpStatus::Paid)->whereNull('stripe_transfer_id')->lockForUpdate()->get() as $topUp) {
                $topUpTransfer = $this->stripe->createTransfer([
                    'amount' => $topUp->detailer_share_pence,
                    'currency' => config('payments.currency'),
                    'destination' => $booking->business->stripe_account_id,
                    'source_transaction' => $topUp->stripe_charge_id,
                    'transfer_group' => $booking->reference,
                    'metadata' => ['booking_id' => $booking->id, 'reference' => $booking->reference, 'size_top_up_id' => $topUp->id],
                ], IdempotencyKey::for($topUp, 'payout'));

                $topUp->update(['stripe_transfer_id' => $topUpTransfer->id]);
                LedgerEntry::record($booking, LedgerType::Transfer, $topUp->detailer_share_pence, $topUpTransfer->id);
            }
            $booking->moveTo(BookingStatus::PaidOut, note: 'Paid '.Format::money($amount));

            return $payout;
        });

        if ($payout) {
            $booking->loadMissing('business.owners');
            Notification::send($booking->business->owners, new PayoutSent($payout));
        }

        return $payout;
    }
}
