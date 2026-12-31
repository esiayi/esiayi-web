<?php

namespace App\Domain\Bookings\Notifications;

use App\Domain\Bookings\Models\Booking;
use App\Support\Format;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To the detailer's owners. The slot is free again. */
class BookingCancelledByCustomer extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Booking $booking) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'sms'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $b = $this->booking->loadMissing('payment');
        $kept = $b->payment ? $b->payment->amount_pence - $b->payment->refunded_pence : 0;
        $share = $kept > 0 ? intdiv($b->detailer_share_pence * $kept, max(1, $b->total_pence)) : 0;

        $mail = (new MailMessage)
            ->subject('Cancelled: '.Format::when($b->starts_at))
            ->line("The customer cancelled {$b->reference} on ".Format::when($b->starts_at).'. That time is free again.');

        return $share > 0 ? $mail->line('It was a late cancellation, so you\'ll still be paid '.Format::money($share).'.') : $mail;
    }

    public function toSms(object $notifiable): string
    {
        return 'ESIAYI: The customer cancelled '.Format::when($this->booking->starts_at).", {$this->booking->vehicle_registration}. That time is free again.";
    }
}
