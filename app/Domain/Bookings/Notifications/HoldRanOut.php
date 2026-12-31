<?php

namespace App\Domain\Bookings\Notifications;

use App\Domain\Bookings\Models\Booking;
use App\Support\Format;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Sent a while after an unpaid hold lapses, unless the customer has booked since. */
class HoldRanOut extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Booking $booking) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        return ! $notifiable->bookings()->whereNotNull('confirmed_at')->where('created_at', '>', $this->booking->created_at)->exists();
    }

    public function toMail(object $notifiable): MailMessage
    {
        $b = $this->booking->loadMissing(['business', 'service']);

        return (new MailMessage)
            ->subject("Still want your {$b->service?->name} with {$b->business->name}?")
            ->line('We held '.Format::when($b->starts_at)." for you, but the payment didn't go through in time, so the time went back on sale.")
            ->line('Your car and extras are saved. Pick the same time if it\'s still free, or another one.')
            ->action('Choose a time', $b->service ? $b->rebookUrl() : route('detailers.show', $b->business))
            ->line('Nothing was charged.');
    }
}
