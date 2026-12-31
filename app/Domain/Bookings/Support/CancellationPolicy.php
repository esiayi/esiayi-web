<?php

namespace App\Domain\Bookings\Support;

use App\Domain\Bookings\Models\Booking;
use App\Support\Format;
use Carbon\CarbonImmutable;

/** What a customer gets back for cancelling a paid booking. The numbers live in config('bookings.cancellation'). */
final class CancellationPolicy
{
    public static function freeUntil(Booking $booking): CarbonImmutable
    {
        return $booking->starts_at->subHours(config('bookings.cancellation.full_refund_until_hours_before'));
    }

    public static function refundPence(Booking $booking): int
    {
        $refundable = $booking->payment?->refundablePence() ?? 0;

        if (now()->lessThan(self::freeUntil($booking))) {
            return $refundable;
        }

        return min($refundable, intdiv($booking->total_pence * config('bookings.cancellation.late_refund_percent'), 100));
    }

    public static function describe(Booking $booking): string
    {
        return self::describeFor($booking->starts_at);
    }

    /** The same wording before a booking exists, for the time a customer is about to hold. */
    public static function describeFor(CarbonImmutable $startsAt): string
    {
        $hours = config('bookings.cancellation.full_refund_until_hours_before');
        $percent = config('bookings.cancellation.late_refund_percent');
        $freeUntil = $startsAt->subHours($hours);

        if (now()->lessThan($freeUntil)) {
            return 'Free to cancel until '.Format::when($freeUntil).". After that you get {$percent}% back.";
        }

        return "It starts within {$hours} hours, so cancelling gets you {$percent}% back.";
    }
}
