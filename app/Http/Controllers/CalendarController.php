<?php

namespace App\Http\Controllers;

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Bookings\Enums\BookingStatus;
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

    /** A detailer's live jobs as a calendar feed that Google, Apple or Outlook Calendar keeps in sync. */
    public function business(string $token): Response
    {
        $business = DetailerBusiness::where('calendar_token', $token)->firstOrFail();
        $escape = fn (string $text) => str_replace("\n", '\\n', addcslashes($text, ',;\\'));
        $stamp = fn ($t) => $t->utc()->format('Ymd\THis\Z');

        $events = $business->bookings()
            ->with(['service', 'customer'])
            ->whereIn('status', [BookingStatus::Confirmed, BookingStatus::InProgress, BookingStatus::Completed, BookingStatus::PaidOut])
            ->whereBetween('starts_at', [now()->subDays(30), now()->addDays(120)])
            ->orderBy('starts_at')
            ->get()
            ->flatMap(fn (Booking $b) => [
                'BEGIN:VEVENT',
                "UID:{$b->reference}@esiayi",
                'DTSTAMP:'.$stamp(now()),
                'DTSTART:'.$stamp($b->starts_at),
                'DTEND:'.$stamp($b->ends_at),
                'SUMMARY:'.$escape(($b->service?->name ?? 'Job').' · '.$b->vehicle_registration),
                'LOCATION:'.$escape($b->mode === ServiceMode::Mobile ? collect([$b->address_line_1, $b->postcode])->filter()->join(', ') : 'At your unit'),
                'DESCRIPTION:'.$escape(collect(["Customer: {$b->customer?->name}", $b->customer_notes ? "Notes: {$b->customer_notes}" : null, "Booking {$b->reference}"])->filter()->join("\n")),
                'END:VEVENT',
            ]);

        $ics = implode("\r\n", ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//ESIAYI//Jobs//EN', 'CALSCALE:GREGORIAN', 'X-WR-CALNAME:'.$escape("ESIAYI jobs, {$business->name}"), ...$events, 'END:VCALENDAR', '']);

        return response($ics, 200, ['Content-Type' => 'text/calendar; charset=utf-8']);
    }
}
