<?php

namespace App\Domain\Payments\Support;

use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Enums\TopUpStatus;
use App\Domain\Bookings\Models\Booking;
use Carbon\CarbonImmutable;

/**
 * What a detailer earns from one booking, worked out the way PayDetailer pays it:
 * their share of the job, less their part of any refund, plus their share of a paid size top-up.
 */
final class JobEarnings
{
    public const UPCOMING = 'upcoming';

    public const DUE = 'due';

    public const HELD = 'held';

    public const WAITING = 'waiting';

    public const PAID = 'paid';

    private function __construct(
        public readonly int $jobPrice,
        public readonly int $fee,
        public readonly int $refundPart,
        public readonly int $topUpShare,
        public readonly int $youGet,
        public readonly string $state,
        public readonly ?CarbonImmutable $dueAt,
        public readonly ?CarbonImmutable $paidAt,
    ) {}

    /** Needs the booking's payment, payout, top-ups, issues and business. */
    public static function for(Booking $booking): self
    {
        $booking->loadMissing(['payment', 'payout', 'topUps', 'issues', 'business']);
        $payment = $booking->payment;
        $share = $booking->detailer_share_pence;

        if ($booking->payout) {
            $base = $booking->payout->amount_pence - $booking->payout->reversed_pence;
        } elseif ($payment && $payment->amount_pence > 0) {
            $base = intdiv($share * ($payment->amount_pence - $payment->refunded_pence), $payment->amount_pence);
        } else {
            $base = $share;
        }

        $topUpShare = (int) $booking->topUps->where('status', TopUpStatus::Paid)->sum('detailer_share_pence');
        $delay = (int) config('payments.payout_delay_hours');

        [$state, $dueAt] = match (true) {
            $booking->payout !== null => [self::PAID, null],
            in_array($booking->status, [BookingStatus::Confirmed, BookingStatus::InProgress], true) => [self::UPCOMING, null],
            $booking->status === BookingStatus::Disputed,
            $booking->issues->contains('status', 'open'),
            $payment?->disputed_at !== null => [self::HELD, null],
            ! $booking->business->payouts_enabled => [self::WAITING, null],
            $booking->status === BookingStatus::CancelledByCustomer => [self::DUE, $booking->starts_at],
            default => [self::DUE, $booking->completed_at?->addHours($delay)],
        };

        return new self(
            jobPrice: $booking->fee_pence + $share,
            fee: $booking->fee_pence,
            refundPart: $share - $base,
            topUpShare: $topUpShare,
            youGet: $base + $topUpShare,
            state: $state,
            dueAt: $dueAt,
            paidAt: $booking->payout?->created_at?->toImmutable(),
        );
    }

    public function label(): string
    {
        return match ($this->state) {
            self::PAID => 'Paid',
            self::UPCOMING => 'Booked',
            self::HELD => 'On hold',
            self::WAITING => 'Waiting for payouts',
            default => $this->dueAt?->isPast() ? 'Due now' : 'Due',
        };
    }

    public function colour(): string
    {
        return match ($this->state) {
            self::PAID => 'success',
            self::HELD, self::WAITING => 'warning',
            self::DUE => 'info',
            default => 'gray',
        };
    }
}
