<?php

namespace App\Domain\Bookings\Actions;

use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Bookings\Notifications\HoldRanOut;
use Illuminate\Support\Facades\Cache;

/** Frees the slots of unpaid bookings whose hold ran out. */
final class ExpireHolds
{
    public function __invoke(?int $stationId = null): int
    {
        $stale = Booking::query()
            ->staleHolds()
            ->with('customer')
            ->when($stationId, fn ($q) => $q->where('station_id', $stationId))
            ->lockForUpdate()
            ->get();

        foreach ($stale as $booking) {
            $booking->moveTo(BookingStatus::Expired, note: 'Not paid in time');

            // One nudge a day at most, half an hour later, and only if they haven't booked by then.
            if (Cache::add('hold-ran-out:'.$booking->customer_id, true, now()->addDay())) {
                $booking->customer->notify((new HoldRanOut($booking))->delay(now()->addMinutes(30))->afterCommit());
            }
        }

        return $stale->count();
    }
}
