<?php

namespace App\Domain\Bookings\Notifications;

use App\Domain\Bookings\Models\SizeTopUp;
use App\Support\Format;
use Filament\Facades\Filament;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To the detailer's owners when the customer has paid the size difference, so the job can start. */
class SizeDifferencePaid extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public SizeTopUp $topUp) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $t = $this->topUp->loadMissing('booking.business');

        return (new MailMessage)
            ->subject("Size difference paid: you can start {$t->booking->vehicle_registration}")
            ->line('The customer paid '.Format::money($t->amount_pence).' for the bigger size. You can start the job now.')
            ->line('Your share of it, '.Format::money($t->detailer_share_pence).', is paid with the job.')
            ->action('Open the booking', Filament::getPanel('partner')->getUrl($t->booking->business));
    }
}
