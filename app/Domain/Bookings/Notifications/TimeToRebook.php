<?php

namespace App\Domain\Bookings\Notifications;

use App\Domain\Bookings\Models\Booking;
use App\Support\Format;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\URL;

/** To a customer some weeks after a finished job, with a link that books the same job again. */
class TimeToRebook extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Booking $booking) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $b = $this->booking;
        $weeks = (int) round($b->completed_at->diffInDays(now()) / 7);

        return (new MailMessage)
            ->subject("Time for another clean, {$notifiable->name}?")
            ->line("It's been about {$weeks} weeks since {$b->business->name} cleaned {$b->vehicle_registration} on ".Format::local($b->completed_at)->format('j F').'.')
            ->line('Book the same job again in a minute: your car and the extras you chose are filled in.')
            ->action('Book again', $b->service ? $b->rebookUrl() : route('detailers.show', $b->business))
            ->line('Don\'t want these reminders? [Turn them off]('.URL::signedRoute('reminders.off', $notifiable).').');
    }
}
