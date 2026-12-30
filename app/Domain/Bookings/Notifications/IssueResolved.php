<?php

namespace App\Domain\Bookings\Notifications;

use App\Domain\Bookings\Models\BookingIssue;
use App\Support\Format;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class IssueResolved extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public BookingIssue $issue) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject("About the problem you reported with {$this->issue->booking->reference}")
            ->line($this->issue->resolution);

        if ($this->issue->refund_pence > 0) {
            $mail->line('We\'ve refunded '.Format::money($this->issue->refund_pence).'. It usually reaches your card in 5 to 10 days.');
        }

        return $mail;
    }
}
