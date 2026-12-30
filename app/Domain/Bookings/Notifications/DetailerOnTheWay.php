<?php

namespace App\Domain\Bookings\Notifications;

use App\Domain\Bookings\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DetailerOnTheWay extends Notification implements ShouldQueue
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
            ->subject("{$b->business->name} is on the way")
            ->line("{$b->business->name} is on the way to {$b->address_line_1}.")
            ->line("Have the keys to {$b->vehicle_registration} handy, and make sure they can park next to it.");
    }
}
