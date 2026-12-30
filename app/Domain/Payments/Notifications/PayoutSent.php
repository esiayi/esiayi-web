<?php

namespace App\Domain\Payments\Notifications;

use App\Domain\Payments\Models\Payout;
use App\Support\Format;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class PayoutSent extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Payout $payout) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $booking = $this->payout->booking;

        return (new MailMessage)
            ->subject('Paid: '.Format::money($this->payout->amount_pence)." for {$booking->reference}")
            ->line('We\'ve sent you '.Format::money($this->payout->amount_pence).' for the job on '.Format::when($booking->starts_at).'.')
            ->line('Stripe pays it into your bank on your usual payout schedule.');
    }
}
