<?php

namespace App\Domain\Payments\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Something about money that a person at ESIAYI needs to look at. */
class StaffAlert extends Notification implements ShouldQueue
{
    use Queueable;

    /** @param list<string> $lines */
    public function __construct(public string $subject, public array $lines) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject("[ESIAYI] {$this->subject}");

        foreach ($this->lines as $line) {
            $mail->line($line);
        }

        return $mail->action('Open the admin panel', url('/admin'));
    }
}
