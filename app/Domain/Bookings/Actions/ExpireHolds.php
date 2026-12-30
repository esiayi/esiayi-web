<?php

namespace App\Domain\Bookings\Actions;

use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Models\Booking;

/** Frees the slots of unpaid bookings whose hold ran out. */
final class ExpireHolds
{
    public function __invoke(?int $stationId = null): int
    {
        $stale = Booking::query()
            ->staleHolds()
            ->when($stationId, fn ($q) => $q->where('station_id', $stationId))
            ->lockForUpdate()
            ->get();

        foreach ($stale as $booking) {
            $booking->moveTo(BookingStatus::Expired, note: 'Not paid in time');
        }

        return $stale->count();
    }
}
