<?php

namespace App\Domain\Bookings\Notifications;

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Bookings\Models\Booking;
use App\Support\Format;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BookingConfirmed extends Notification implements ShouldQueue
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
        $where = $b->mode === ServiceMode::Mobile
            ? collect([$b->address_line_1, $b->postcode])->filter()->join(', ')
            : "{$b->business->unit_address}, {$b->business->base_postcode}";

        return (new MailMessage)
            ->subject("Booked: {$b->business->name}, ".Format::when($b->starts_at))
            ->greeting('You\'re booked in')
            ->line("{$b->business->name} will see you on ".Format::when($b->starts_at).'.')
            ->line("Where: {$where}")
            ->line("Car: {$b->vehicle_registration}")
            ->line('Paid: '.Format::money($b->total_pence).", to ESIAYI as agent for {$b->business->name}".($b->business->vat_number ? " (VAT number {$b->business->vat_number})" : '').'.')
            ->line($b->express_start_requested_at
                ? 'You asked for the job to be done within your 14-day period to cancel. You can still cancel as the terms say, but not once the job is done.'
                : 'You can cancel as the terms say.')
            ->action('See your booking', route('bookings.show', $b))
            ->line("Your reference is {$b->reference}.");
    }

    public function toSms(object $notifiable): string
    {
        $b = $this->booking->loadMissing('business');

        return "ESIAYI: You're booked with {$b->business->name}, ".Format::when($b->starts_at).'. Details: '.route('bookings.show', $b);
    }
}
