<?php

namespace App\Domain\Bookings\Actions;

use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Bookings\Notifications\BookingCancelled;
use App\Domain\Bookings\Notifications\BookingCancelledByCustomer;
use App\Domain\Payments\Actions\RefundPayment;
use App\Domain\Payments\Support\Staff;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\Notification;

/** Cancels a confirmed booking and refunds the customer, in full unless a smaller refund is given. */
final class CancelBooking
{
    public function __construct(private RefundPayment $refund) {}

    public function __invoke(Booking $booking, BookingStatus $as, User $actor, string $reason, ?int $refundPence = null): void
    {
        if (! in_array($as, [BookingStatus::CancelledByCustomer, BookingStatus::CancelledByDetailer], true)) {
            throw new DomainException('Cancel as the customer or the detailer.');
        }

        $booking->loadMissing(['payment', 'customer', 'business.owners']);
        $booking->moveTo($as, $actor, $reason);

        $refundable = $booking->payment?->refundablePence() ?? 0;
        $refunded = min($refundPence ?? $refundable, $refundable);

        if ($refunded > 0) {
            ($this->refund)($booking, $refunded, $reason, $actor);
        }

        if ($booking->payment && $booking->payment->refresh()->refundablePence() === 0) {
            $booking->moveTo(BookingStatus::Refunded, $actor, 'Refunded in full');
        }

        $booking->customer->notify(new BookingCancelled($booking, $refunded, $reason, byCustomer: $actor->is($booking->customer)));

        if ($as === BookingStatus::CancelledByCustomer) {
            Notification::send($booking->business->owners, new BookingCancelledByCustomer($booking));
        }

        if ($as === BookingStatus::CancelledByDetailer && ! $actor->isStaff()) {
            Staff::alert("{$booking->business->name} cancelled {$booking->reference}", [
                "Reason: {$reason}",
                'The customer has been refunded in full and told.',
            ]);
        }
    }
}
