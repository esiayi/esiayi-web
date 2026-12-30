<?php

namespace App\Http\Controllers;

use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Models\Booking;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BookingController
{
    public function index(Request $request): View
    {
        $bookings = $request->user()->bookings()
            ->with('business')
            ->whereNotIn('status', [BookingStatus::Expired, BookingStatus::CancelledByCustomer])
            ->orderByDesc('starts_at')
            ->get();

        return view('bookings.index', [
            'upcoming' => $bookings->filter(fn (Booking $b) => $b->ends_at->isFuture())->sortBy('starts_at'),
            'past' => $bookings->filter(fn (Booking $b) => $b->ends_at->isPast()),
        ]);
    }

    public function show(Request $request, Booking $booking): View
    {
        abort_unless($booking->customer_id === $request->user()->id, 404);

        return view('bookings.show', ['booking' => $booking->load(['business', 'items', 'station'])]);
    }

    public function release(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($booking->customer_id === $request->user()->id, 404);

        if ($booking->isHeld()) {
            $booking->moveTo(BookingStatus::CancelledByCustomer, $request->user(), 'Released before paying');
        }

        return redirect()->route('detailers.show', $booking->business)->with('status', 'We let that time go.');
    }
}
