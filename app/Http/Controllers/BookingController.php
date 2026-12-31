<?php

namespace App\Http\Controllers;

use App\Domain\Bookings\Actions\CancelBooking;
use App\Domain\Bookings\Actions\ReportProblem;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Enums\TopUpStatus;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Bookings\Models\SizeTopUp;
use App\Domain\Bookings\Support\CancellationPolicy;
use App\Domain\Payments\Actions\SyncPaymentIntent;
use App\Domain\Payments\Actions\SyncTopUpIntent;
use App\Domain\Payments\Stripe\StripeGateway;
use App\Domain\Reviews\Actions\LeaveReview;
use App\Support\Format;
use DomainException;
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

        $upcoming = fn (Booking $b) => $b->status->blocksTime() && $b->ends_at->isFuture();

        return view('bookings.index', [
            'upcoming' => $bookings->filter($upcoming)->sortBy('starts_at'),
            'past' => $bookings->reject($upcoming),
        ]);
    }

    public function show(Request $request, Booking $booking): View
    {
        abort_unless($booking->customer_id === $request->user()->id, 404);

        return view('bookings.show', [
            'booking' => $booking->load(['business', 'items', 'station', 'payment', 'photos', 'review', 'issues', 'rental.car', 'rental.inspections', 'topUps']),
            'moreServices' => $booking->business->services()->whereNull('parent_service_id')->where('is_active', true)
                ->whereKeyNot($booking->service?->parent_service_id ?? $booking->service_id)
                ->has('prices')->with('prices')->orderBy('name')->limit(3)->get(),
        ]);
    }

    public function cancel(Request $request, Booking $booking, CancelBooking $cancel): RedirectResponse
    {
        abort_unless($booking->customer_id === $request->user()->id, 404);

        if ($booking->status !== BookingStatus::Confirmed) {
            return back()->with('status', 'This booking can no longer be cancelled here. Contact us if you need help.');
        }

        $refund = CancellationPolicy::refundPence($booking);
        $cancel($booking, BookingStatus::CancelledByCustomer, $request->user(), 'Cancelled by the customer', $refund);

        return redirect()->route('bookings.show', $booking)->with('status', $refund > 0
            ? 'Cancelled. We\'ve refunded '.Format::money($refund).'; it usually reaches your card in 5 to 10 days.'
            : 'Cancelled.');
    }

    public function reportProblem(Request $request, Booking $booking, ReportProblem $report): RedirectResponse
    {
        abort_unless($booking->customer_id === $request->user()->id, 404);
        $data = $request->validate(['description' => ['required', 'string', 'min:10', 'max:2000']]);

        try {
            $report($booking, $request->user(), $data['description']);
        } catch (DomainException $e) {
            return back()->with('status', $e->getMessage());
        }

        return back()->with('status', 'Thanks for telling us. We\'ll look into it and get back to you, usually within a working day.');
    }

    public function review(Request $request, Booking $booking, LeaveReview $leave): RedirectResponse
    {
        abort_unless($booking->customer_id === $request->user()->id, 404);
        $data = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $leave($booking, $request->user(), (int) $data['rating'], $data['comment'] ?? null);
        } catch (DomainException $e) {
            return back()->with('status', $e->getMessage());
        }

        return back()->with('status', 'Thanks for your review.');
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

    public function topUpReturn(Request $request, Booking $booking, SizeTopUp $topUp, StripeGateway $stripe, SyncTopUpIntent $sync): RedirectResponse
    {
        abort_unless($booking->customer_id === $request->user()->id, 404);

        if ($topUp->stripe_payment_intent_id) {
            $sync($stripe->retrievePaymentIntent($topUp->stripe_payment_intent_id));
        }

        return redirect()->route('bookings.show', $booking)->with('status', $topUp->refresh()->status === TopUpStatus::Paid
            ? "Paid. We've told {$booking->business->name} they can start."
            : "We're still waiting for your bank to confirm the payment.");
    }

    public function release(Request $request, Booking $booking): RedirectResponse
    {
        abort_unless($booking->customer_id === $request->user()->id, 404);

        if ($booking->isHeld()) {
            $booking->moveTo(BookingStatus::CancelledByCustomer, $request->user(), 'Released before paying');
        }

        return redirect()->route('detailers.show', $booking->business)->with('status', 'That time is free again. You haven\'t been charged.');
    }
}
