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

/** Sent to the customer and to the detailer's owners, the day before and two hours before. */
class BookingReminder extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Booking $booking, public bool $forDetailer, public bool $soon) {}

    public function via(object $notifiable): array
    {
        // A text only for the two-hour reminder; the day before is an email.
        return $this->soon ? ['mail', 'sms'] : ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $b = $this->booking->loadMissing(['business', 'service']);
        $when = $this->soon ? 'in two hours' : 'tomorrow';

        if ($this->forDetailer) {
            return (new MailMessage)
                ->subject(($b->service?->name ?? 'Job')." {$when}: ".Format::when($b->starts_at))
                ->line(($b->service?->name ?? 'A job').' '.Format::when($b->starts_at).", {$b->vehicle_registration}.")
                ->line($b->mode === ServiceMode::Mobile ? "At {$b->address_line_1}, {$b->postcode}." : 'At your unit.')
                ->action('Open your bookings', Filament::getPanel('partner')->getUrl($b->business));
        }

        return (new MailMessage)
            ->subject("Reminder: {$b->business->name} {$when}")
            ->line("{$b->business->name} ".($b->mode === ServiceMode::Mobile ? 'comes to you' : 'expects you').' '.Format::when($b->starts_at).'.')
            ->action('See your booking', route('bookings.show', $b));
    }

    public function toSms(object $notifiable): string
    {
        $b = $this->booking->loadMissing(['business', 'service']);
        $time = Format::local($b->starts_at)->format('H:i');

        if ($this->forDetailer) {
            return 'ESIAYI: '.($b->service?->name ?? 'Job')." at {$time}, {$b->vehicle_registration}, ".($b->mode === ServiceMode::Mobile ? $b->postcode : 'at your unit').'.';
        }

        return "ESIAYI: Reminder, {$b->business->name} ".($b->mode === ServiceMode::Mobile ? 'comes to you' : 'expects you')." at {$time}. ".route('bookings.show', $b);
    }
}
