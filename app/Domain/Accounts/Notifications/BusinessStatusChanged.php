<?php

namespace App\Domain\Accounts\Notifications;

use App\Domain\Accounts\Enums\BusinessStatus;
use App\Domain\Accounts\Models\DetailerBusiness;
use Filament\Facades\Filament;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class BusinessStatusChanged extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public DetailerBusiness $business) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $name = $this->business->name;
        $url = Filament::getPanel('partner')->getUrl($this->business);

        return match ($this->business->status) {
            BusinessStatus::Approved => (new MailMessage)
                ->subject("{$name} is approved")
                ->line("We've checked your documents and approved {$name}.")
                ->line('Customers can book you once your setup checklist is complete.')
                ->action('Open your dashboard', $url),
            BusinessStatus::Rejected => (new MailMessage)
                ->subject("We couldn't approve {$name} yet")
                ->line("We couldn't approve {$name} yet, for this reason:")
                ->line($this->business->status_reason)
                ->line('Fix it in your dashboard and reply to this email when you are ready for another look.')
                ->action('Open your dashboard', $url),
            BusinessStatus::Suspended => (new MailMessage)
                ->subject("{$name} is suspended")
                ->line("Customers can't book {$name} for now, for this reason:")
                ->line($this->business->status_reason)
                ->line('Reply to this email to talk it through.'),
            BusinessStatus::Pending => (new MailMessage)->subject("{$name} is waiting for review"),
        };
    }
}
