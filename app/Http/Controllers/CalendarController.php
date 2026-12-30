<?php

namespace App\Http\Controllers;

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Bookings\Models\Booking;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/** An .ics file so customers can put their booking in their own calendar. */
class CalendarController
{
    public function __invoke(Request $request, Booking $booking): Response
    {
        abort_unless($booking->customer_id === $request->user()->id && $booking->payment?->status->isPaid(), 404);
        $booking->loadMissing(['business', 'service']);

        $where = $booking->mode === ServiceMode::Mobile
            ? collect([$booking->address_line_1, $booking->postcode])->filter()->join(', ')
            : "{$booking->business->unit_address}, {$booking->business->base_postcode}";
        $escape = fn (string $text) => addcslashes($text, ',;\\');
        $stamp = fn ($t) => $t->utc()->format('Ymd\THis\Z');

        $ics = implode("\r\n", [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//ESIAYI//Bookings//EN',
            'CALSCALE:GREGORIAN',
            'BEGIN:VEVENT',
            "UID:{$booking->reference}@esiayi",
            'DTSTAMP:'.$stamp(now()),
            'DTSTART:'.$stamp($booking->starts_at),
            'DTEND:'.$stamp($booking->ends_at),
            'SUMMARY:'.$escape(($booking->service?->name ?? 'Car detailing')." with {$booking->business->name}"),
            'LOCATION:'.$escape($where),
            'DESCRIPTION:'.$escape("Booking {$booking->reference}. ".route('bookings.show', $booking)),
            'END:VEVENT',
            'END:VCALENDAR',
            '',
        ]);

        return response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"esiayi-{$booking->reference}.ics\"",
        ]);
    }
}
