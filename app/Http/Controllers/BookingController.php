<?php

namespace App\Http\Controllers;

use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Payments\Actions\SyncPaymentIntent;
use App\Domain\Payments\Stripe\StripeGateway;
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

    /** Stripe sends the customer here after paying. Asks Stripe directly rather than trusting the redirect. */
    public function return(Request $request, Booking $booking, StripeGateway $stripe, SyncPaymentIntent $sync): RedirectResponse
    {
        abort_unless($booking->customer_id === $request->user()->id, 404);

        if ($booking->payment) {
            $sync($stripe->retrievePaymentIntent($booking->payment->stripe_payment_intent_id));
        }

        $booking->refresh();
        $message = match (true) {
            $booking->status === BookingStatus::Confirmed => "You're booked. We've emailed you the details.",
            $booking->payment?->status->isPaid() => "Your payment came through after the hold ran out, so we've refunded it in full.",
            default => "We're still waiting for your bank to confirm the payment.",
        };

        return redirect()->route('bookings.show', $booking)->with('status', $message);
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
