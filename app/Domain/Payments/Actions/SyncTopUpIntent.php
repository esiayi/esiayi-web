<?php

namespace App\Domain\Payments\Actions;

use App\Domain\Bookings\Enums\TopUpStatus;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Bookings\Models\SizeTopUp;
use App\Domain\Bookings\Notifications\SizeDifferencePaid;
use App\Domain\Payments\Enums\LedgerType;
use App\Domain\Payments\Models\LedgerEntry;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Stripe\PaymentIntent;

/** Records a paid size difference, from the webhook or the page the customer comes back to. Safe to run again. */
final class SyncTopUpIntent
{
    public function __invoke(PaymentIntent $intent): void
    {
        if ($intent->status !== PaymentIntent::STATUS_SUCCEEDED) {
            return;
        }

        $topUp = DB::transaction(function () use ($intent) {
            $topUp = SizeTopUp::where('stripe_payment_intent_id', $intent->id)->lockForUpdate()->first();

            if ($topUp === null || $topUp->status === TopUpStatus::Paid) {
                return null;
            }

            $chargeId = is_string($intent->latest_charge) ? $intent->latest_charge : $intent->latest_charge?->id;
            $topUp->update(['status' => TopUpStatus::Paid, 'stripe_charge_id' => $chargeId, 'paid_at' => now()]);

            $booking = Booking::whereKey($topUp->booking_id)->lockForUpdate()->first();
            $booking->update(['size_class' => $topUp->to_size, 'size_unsure' => false]);
            LedgerEntry::record($booking, LedgerType::Charge, $topUp->amount_pence, $chargeId);

            return $topUp;
        });

        if ($topUp) {
            Notification::send($topUp->booking->business->owners, new SizeDifferencePaid($topUp));
        }
    }
}
