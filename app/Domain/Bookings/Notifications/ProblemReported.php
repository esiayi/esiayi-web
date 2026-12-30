<?php

namespace App\Domain\Bookings\Notifications;

use App\Domain\Bookings\Models\BookingIssue;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To the detailer's owners: a customer has reported a problem, and the payout waits for ESIAYI. */
class ProblemReported extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public BookingIssue $issue) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("A customer reported a problem with {$this->issue->booking->reference}")
            ->line('What they said: '.$this->issue->description)
            ->line('ESIAYI will look into it and may contact you. The payout for this job waits until it is settled.');
    }
}
