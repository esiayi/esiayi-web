<?php

namespace App\Domain\Bookings\Enums;

enum BookingStatus: string
{
    case PendingPayment = 'pending_payment';
    case Expired = 'expired';
    case Confirmed = 'confirmed';
    case InProgress = 'in_progress';
    case Completed = 'completed';
    case PaidOut = 'paid_out';
    case CancelledByCustomer = 'cancelled_by_customer';
    case CancelledByDetailer = 'cancelled_by_detailer';
    case Refunded = 'refunded';
    case Disputed = 'disputed';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => 'Waiting for payment',
            self::Expired => 'Expired',
            self::Confirmed => 'Confirmed',
            self::InProgress => 'In progress',
            self::Completed => 'Completed',
            self::PaidOut => 'Paid out',
            self::CancelledByCustomer => 'Cancelled by customer',
            self::CancelledByDetailer => 'Cancelled by detailer',
            self::Refunded => 'Refunded',
            self::Disputed => 'Disputed',
        };
    }

    /** The wording customers see. Payouts and disputes are none of their concern. */
    public function customerLabel(): string
    {
        return match ($this) {
            self::PendingPayment => 'Waiting for payment',
            self::Expired => 'Not booked',
            self::Confirmed => 'Confirmed',
            self::InProgress => 'In progress',
            self::Completed, self::PaidOut, self::Disputed => 'Completed',
            self::CancelledByCustomer => 'Cancelled',
            self::CancelledByDetailer => 'Cancelled by the detailer',
            self::Refunded => 'Cancelled and refunded',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PendingPayment, self::Disputed => 'warning',
            self::Confirmed, self::InProgress => 'info',
            self::Completed, self::PaidOut => 'success',
            self::CancelledByDetailer => 'danger',
            default => 'gray',
        };
    }

    /** Every move a booking may make. Anything else is refused. */
    public function canBecome(self $to): bool
    {
        return in_array($to, match ($this) {
            self::PendingPayment => [self::Confirmed, self::Expired, self::CancelledByCustomer],
            self::Confirmed => [self::InProgress, self::CancelledByCustomer, self::CancelledByDetailer],
            self::InProgress => [self::Completed],
            self::Completed => [self::PaidOut, self::Disputed],
            self::Disputed => [self::PaidOut, self::Refunded],
            // A late cancellation keeps part of the money, and the detailer is paid their share of it.
            self::CancelledByCustomer => [self::Refunded, self::PaidOut],
            self::CancelledByDetailer => [self::Refunded],
            self::Expired, self::PaidOut, self::Refunded => [],
        }, true);
    }

    /** Whether a booking in this status takes up time on its van or bay. */
    public function blocksTime(): bool
    {
        return in_array($this, self::blocking(), true);
    }

    /** @return list<self> Matches the bookings_no_double_booking constraint. */
    public static function blocking(): array
    {
        return [self::PendingPayment, self::Confirmed, self::InProgress];
    }
}
