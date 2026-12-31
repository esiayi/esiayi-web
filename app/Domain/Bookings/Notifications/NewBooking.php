<?php

namespace App\Domain\Bookings\Notifications;

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Bookings\Models\Booking;
use App\Support\Format;
use Filament\Facades\Filament;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** To the detailer's owners when a customer has paid for a job. */
class NewBooking extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Booking $booking) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'sms'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $b = $this->booking->loadMissing(['business', 'service', 'station']);

        return (new MailMessage)
            ->subject('New booking: '.Format::when($b->starts_at))
            ->line(($b->service?->name ?? 'A job').' on '.Format::when($b->starts_at).", on {$b->station->name}.")
            ->line($b->mode === ServiceMode::Mobile ? "At {$b->address_line_1}, {$b->postcode}." : 'At your unit.')
            ->line("Car: {$b->vehicle_registration}, {$b->size_class->label()}.")
            ->line('You\'ll be paid '.Format::money($b->detailer_share_pence).' after the job.')
            ->action('Open your bookings', Filament::getPanel('partner')->getUrl($b->business));
    }

    public function toSms(object $notifiable): string
    {
        $b = $this->booking->loadMissing('service');

        return 'ESIAYI: New booking. '.($b->service?->name ?? 'Job').', '.Format::when($b->starts_at).", {$b->vehicle_registration}. You get ".Format::money($b->detailer_share_pence).'.';
    }
}
