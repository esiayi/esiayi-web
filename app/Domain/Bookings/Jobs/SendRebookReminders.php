<?php

namespace App\Domain\Bookings\Jobs;

use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Bookings\Notifications\TimeToRebook;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Queue\Queueable;

/** One "time for another clean" email per finished job, to customers who haven't booked since and haven't opted out. */
class SendRebookReminders implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        $due = now()->subDays(config('bookings.rebook_reminder_days'));

        Booking::query()
            ->whereIn('status', [BookingStatus::Completed, BookingStatus::PaidOut])
            ->whereNull('rebook_reminded_at')
            ->whereBetween('completed_at', [$due->copy()->subDays(14), $due])
            ->whereHas('customer', fn (Builder $q) => $q->whereNull('reminders_opted_out_at'))
            // Nothing booked or done since: someone who has already come back doesn't need a nudge.
            ->whereNotExists(fn ($q) => $q->from('bookings as later')
                ->whereColumn('later.customer_id', 'bookings.customer_id')
                ->whereColumn('later.created_at', '>', 'bookings.completed_at')
                ->whereIn('later.status', [BookingStatus::PendingPayment, BookingStatus::Confirmed, BookingStatus::InProgress, BookingStatus::Completed, BookingStatus::PaidOut]))
            ->with(['customer', 'business', 'service'])
            ->chunkById(100, function ($bookings) {
                foreach ($bookings as $booking) {
                    if (Booking::whereKey($booking->id)->whereNull('rebook_reminded_at')->update(['rebook_reminded_at' => now()]) === 1) {
                        $booking->customer->notify(new TimeToRebook($booking));
                    }
                }
            });
    }
}
