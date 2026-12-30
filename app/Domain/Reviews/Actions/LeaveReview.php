<?php

namespace App\Domain\Reviews\Actions;

use App\Domain\Bookings\Models\Booking;
use App\Domain\Reviews\Models\Review;
use App\Models\User;
use DomainException;

final class LeaveReview
{
    public function __invoke(Booking $booking, User $customer, int $rating, ?string $comment): Review
    {
        if ($booking->customer_id !== $customer->id || ! $booking->canBeReviewed()) {
            throw new DomainException('You can review a job once it is done, once.');
        }

        return Review::create([
            'booking_id' => $booking->id,
            'detailer_business_id' => $booking->detailer_business_id,
            'customer_id' => $customer->id,
            'rating' => max(1, min(5, $rating)),
            'comment' => trim((string) $comment) ?: null,
        ]);
    }
}
