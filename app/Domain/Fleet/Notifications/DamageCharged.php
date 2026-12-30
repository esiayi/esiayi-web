<?php

namespace App\Domain\Fleet\Notifications;

use App\Domain\Fleet\Models\Rental;
use App\Support\Format;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DamageCharged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Rental $rental, public ?string $notes) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)
            ->subject('Damage to the courtesy car')
            ->line("When {$this->rental->car->registration} came back we found damage that wasn't there at handover.");

        if ($this->notes) {
            $mail->line("What we found: {$this->notes}");
        }

        return $mail
            ->line('We\'ve charged '.Format::money($this->rental->damage_charged_pence).' to your card, as the hire agreement allows.')
            ->action('See the handover and return photos', route('bookings.show', $this->rental->booking))
            ->line('If you think this is wrong, reply to this email and we\'ll look at it again.');
    }
}
