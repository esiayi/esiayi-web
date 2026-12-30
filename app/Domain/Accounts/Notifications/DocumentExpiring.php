<?php

namespace App\Domain\Accounts\Notifications;

use App\Domain\Accounts\Models\BusinessDocument;
use Filament\Facades\Filament;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DocumentExpiring extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public BusinessDocument $document) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $date = $this->document->expires_at->format('j F Y');

        return (new MailMessage)
            ->subject("Your insurance runs out on {$date}")
            ->line("Your public liability insurance on ESIAYI runs out on {$date}.")
            ->line('Upload your new certificate before then, or customers won\'t be able to book you.')
            ->action('Upload it', Filament::getPanel('partner')->getUrl($this->document->business));
    }
}
