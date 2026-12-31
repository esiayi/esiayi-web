<?php

namespace App\Domain\Bookings\Notifications;

use App\Domain\Bookings\Models\SizeTopUp;
use App\Support\Format;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To the customer when the detailer finds their car is bigger than booked. */
class SizeDifferenceToPay extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public SizeTopUp $topUp) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'sms'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $t = $this->topUp->loadMissing('booking.business');
        $b = $t->booking;

        return (new MailMessage)
            ->subject('Your car is a bigger size: '.Format::money($t->amount_pence).' to pay')
            ->line("{$b->business->name} says your car ({$b->vehicle_registration}) is {$t->to_size->label()}, not {$t->from_size->label()} as booked.")
            ->line('Bigger cars take longer, so the job costs '.Format::money($t->amount_pence).' more. They can start as soon as you\'ve paid.')
            ->action('Pay the difference', route('bookings.show', $b))
            ->line('If you think the size is wrong, reply to this email and we\'ll sort it out.');
    }

    public function toSms(object $notifiable): string
    {
        $t = $this->topUp->loadMissing('booking.business');

        return "ESIAYI: {$t->booking->business->name} says your car is {$t->to_size->label()}. Pay ".Format::money($t->amount_pence).' more so they can start: '.route('bookings.show', $t->booking);
    }
}
