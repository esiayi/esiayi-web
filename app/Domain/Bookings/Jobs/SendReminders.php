<?php

namespace App\Domain\Bookings\Jobs;

use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Bookings\Notifications\BookingReminder;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;

/** Reminds the customer and the detailer the day before and two hours before. Runs every five minutes. */
class SendReminders implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        $this->remind('reminded_day_before_at', 24, soon: false);
        $this->remind('reminded_soon_at', 2, soon: true);
    }

    private function remind(string $column, int $hours, bool $soon): void
    {
        Booking::query()
            ->with(['customer', 'business.owners'])
            ->where('status', BookingStatus::Confirmed)
            ->whereNull($column)
            ->where('starts_at', '>', now())
            ->where('starts_at', '<=', now()->addHours($hours))
            // Booked inside the window: the confirmation email already did this job.
            ->whereRaw("confirmed_at <= starts_at - make_interval(hours => {$hours})")
            ->each(function (Booking $booking) use ($column, $soon) {
                $booking->update([$column => now()]);
                $booking->customer->notify(new BookingReminder($booking, forDetailer: false, soon: $soon));
                Notification::send($booking->business->owners, new BookingReminder($booking, forDetailer: true, soon: $soon));
            });
    }
}
