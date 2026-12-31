<?php

namespace App\Support\Demo;

use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Payments\Actions\PayDetailer;
use App\Domain\Payments\Models\Payout;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Moves a booking's clock for a live walkthrough, so nobody waits hours for a job to start or two days for a payout.
 * It writes the times directly instead of going through the booking actions: local and test databases only.
 */
final class DemoClock
{
    public function __construct(private PayDetailer $pay) {}

    /** A paid booking, and its courtesy car, now starts in five minutes, so the detailer can start it straight away. */
    public function startSoon(Booking $booking): CarbonImmutable
    {
        $this->guard();
        $this->expect($booking, [BookingStatus::Confirmed], 'paid and not started yet');

        $startsAt = now()->toImmutable()->addMinutes(5)->startOfMinute();
        $this->shift($booking, (int) $booking->starts_at->diffInSeconds($startsAt, false));

        return $startsAt;
    }

    /** A paid job now finished just past the problem window, and the detailer is paid if nothing holds the payout. */
    public function skipAhead(Booking $booking): ?Payout
    {
        $this->guard();
        $this->expect($booking, [BookingStatus::Confirmed, BookingStatus::InProgress, BookingStatus::Completed], 'paid and not paid out yet');

        $doneAt = now()->toImmutable()->subHours(config('payments.payout_delay_hours') + 1)->startOfMinute();
        $this->shift($booking, (int) $booking->ends_at->diffInSeconds($doneAt, false));

        $booking->refresh();
        DB::table('bookings')->where('id', $booking->id)->update([
            'status' => BookingStatus::Completed->value,
            'started_at' => $booking->started_at ?? $booking->starts_at,
            'completed_at' => $doneAt,
        ]);

        return PayDetailer::due()->whereKey($booking->id)->exists() ? ($this->pay)($booking->refresh()) : null;
    }

    /** Why a finished job isn't being paid out, in words for the person running the demo. */
    public function whyNotPaid(Booking $booking): string
    {
        $booking->loadMissing(['business', 'payment', 'issues']);

        return match (true) {
            $booking->business->stripe_account_id === null || ! $booking->business->payouts_enabled => "{$booking->business->name} hasn't connected payouts with Stripe yet.",
            $booking->payment?->stripe_charge_id === null => 'The booking has no successful card payment.',
            $booking->payment->disputed_at !== null => 'The card payment is disputed, so the payout is on hold.',
            $booking->issues->contains('status', 'open') => 'The customer reported a problem that staff haven\'t resolved.',
            default => 'It is not due for a payout.',
        };
    }

    private function shift(Booking $booking, int $seconds): void
    {
        $by = fn (string $column) => DB::raw("{$column} + make_interval(secs => {$seconds})");

        try {
            DB::transaction(function () use ($booking, $by) {
                DB::table('bookings')->where('id', $booking->id)->update(['starts_at' => $by('starts_at'), 'ends_at' => $by('ends_at'), 'blocked_until' => $by('blocked_until')]);
                DB::table('rentals')->where('booking_id', $booking->id)->update(['starts_at' => $by('starts_at'), 'ends_at' => $by('ends_at'), 'blocked_until' => $by('blocked_until')]);
            });
        } catch (QueryException $e) {
            throw new RuntimeException($e->getCode() === '23P01'
                ? 'That time clashes with another booking for the same van, bay or courtesy car. Try a different booking.'
                : $e->getMessage(), previous: $e);
        }
    }

    /** @param list<BookingStatus> $statuses */
    private function expect(Booking $booking, array $statuses, string $words): void
    {
        if (! in_array($booking->status, $statuses, true)) {
            throw new RuntimeException("{$booking->reference} is {$booking->status->label()}; this needs a booking that's {$words}.");
        }
    }

    private function guard(): void
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Demo commands only run on a local copy of ESIAYI.');
        }
    }
}
