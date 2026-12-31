<?php

namespace App\Domain\Bookings\Notifications;

use App\Domain\Bookings\Models\Booking;
use App\Support\Format;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To the customer when a booking is cancelled, by them, the detailer or ESIAYI. */
class BookingCancelled extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Booking $booking, public int $refundedPence, public ?string $reason = null, public bool $byCustomer = false) {}

    public function via(object $notifiable): array
    {
        // The customer cancelled it themselves, so a text would tell them nothing new.
        return $this->byCustomer ? ['mail'] : ['mail', 'sms'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $b = $this->booking->loadMissing('business');

        $mail = (new MailMessage)
            ->subject("Cancelled: {$b->business->name}, ".Format::when($b->starts_at))
            ->line($this->byCustomer
                ? "You've cancelled your booking with {$b->business->name} on ".Format::when($b->starts_at).'.'
                : "Sorry, your booking with {$b->business->name} on ".Format::when($b->starts_at).' has been cancelled.');

        if ($this->reason && ! $this->byCustomer) {
            $mail->line("Reason: {$this->reason}");
        }

        if ($this->refundedPence > 0) {
            $mail->line('We\'ve refunded '.Format::money($this->refundedPence).'. It usually reaches your card in 5 to 10 days.');
        }

        return $mail->action('Find another time', route('detailers.show', $b->business));
    }

    public function toSms(object $notifiable): string
    {
        $b = $this->booking->loadMissing('business');

        return "ESIAYI: Sorry, {$b->business->name} cancelled your booking for ".Format::when($b->starts_at).'.'
            .($this->refundedPence > 0 ? ' '.Format::money($this->refundedPence).' is on its way back to your card.' : '')
            .' Find another time: '.route('detailers.show', $b->business);
    }
}
