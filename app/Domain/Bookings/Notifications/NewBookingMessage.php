<?php

namespace App\Domain\Bookings\Notifications;

use App\Domain\Bookings\Models\BookingMessage;
use Filament\Facades\Filament;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class NewBookingMessage extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public BookingMessage $message) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $m = $this->message->loadMissing('booking.business', 'sender');
        $b = $m->booking;
        $toCustomer = $notifiable->id === $b->customer_id;
        $from = match ($m->sender_role) {
            BookingMessage::STAFF => 'ESIAYI',
            BookingMessage::DETAILER => $b->business->name,
            default => $m->sender->name,
        };

        return (new MailMessage)
            ->subject("New message from {$from} about {$b->vehicle_registration}")
            ->line("{$from} wrote:")
            ->line('"'.str($m->body)->limit(300).'"')
            ->action('Reply', $toCustomer ? route('bookings.show', $b) : Filament::getPanel('partner')->getUrl($b->business));
    }
}
