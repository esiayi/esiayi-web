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
        $percent = config('bookings.cancellation.late_refund_percent');

        return 'Free to cancel until '.Format::when(self::freeUntil($booking)).". After that you get {$percent}% back.";
    }
}
