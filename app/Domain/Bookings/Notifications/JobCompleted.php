<?php

namespace App\Domain\Bookings\Notifications;

use App\Domain\Bookings\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class JobCompleted extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Booking $booking) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'sms'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $b = $this->booking->loadMissing('business');
        $hours = config('bookings.problem_window_hours');

        return (new MailMessage)
            ->subject("{$b->vehicle_registration} is done")
            ->line("{$b->business->name} has finished. The before and after photos are on your booking.")
            ->action('See the photos and leave a review', route('bookings.show', $b))
            ->line("Not happy with something? Report it on the same page within {$hours} hours and we'll sort it out.");
    }

    public function toSms(object $notifiable): string
    {
        $hours = config('bookings.problem_window_hours');

        return "ESIAYI: {$this->booking->vehicle_registration} is done. See the photos, and report any problem within {$hours} hours: ".route('bookings.show', $this->booking);
    }
}
