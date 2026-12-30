<?php

namespace App\Domain\Bookings\Actions;

use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Bookings\Notifications\BookingCancelled;
use App\Domain\Payments\Actions\RefundPayment;
use App\Domain\Payments\Support\Staff;
use App\Models\User;
use DomainException;

/** Cancels a confirmed booking and refunds the customer in full. */
final class CancelBooking
{
    public function __construct(private RefundPayment $refund) {}

    public function __invoke(Booking $booking, BookingStatus $as, User $actor, string $reason): void
    {
        if (! in_array($as, [BookingStatus::CancelledByCustomer, BookingStatus::CancelledByDetailer], true)) {
            throw new DomainException('Cancel as the customer or the detailer.');
        }

        $booking->moveTo($as, $actor, $reason);

        $refunded = 0;
        if ($booking->payment && $booking->payment->refundablePence() > 0) {
            $refunded = $booking->payment->refundablePence();
            ($this->refund)($booking, $refunded, $reason, $actor);
            $booking->moveTo(BookingStatus::Refunded, $actor, 'Refunded in full');
        }

        $booking->customer->notify(new BookingCancelled($booking, $refunded, $reason));

        if ($as === BookingStatus::CancelledByDetailer && ! $actor->isStaff()) {
            Staff::alert("{$booking->business->name} cancelled {$booking->reference}", [
                "Reason: {$reason}",
                'The customer has been refunded in full and told.',
            ]);
        }
    }
}
