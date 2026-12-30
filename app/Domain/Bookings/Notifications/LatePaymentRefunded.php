<?php

namespace App\Domain\Bookings\Notifications;

use App\Domain\Bookings\Models\Booking;
use App\Support\Format;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** The payment came through after the held time had been let go. */
class LatePaymentRefunded extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Booking $booking) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $b = $this->booking->loadMissing('business');

        return (new MailMessage)
            ->subject('Your payment has been refunded')
            ->line('Your payment for '.Format::when($b->starts_at)." with {$b->business->name} came through after we'd stopped holding the time, so the booking didn't go ahead.")
            ->line('We\'ve refunded the full '.Format::money($b->total_pence).'. It usually reaches your card in 5 to 10 days.')
            ->action('Book again', route('detailers.show', $b->business));
    }
}
