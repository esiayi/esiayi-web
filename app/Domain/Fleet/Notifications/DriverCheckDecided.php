<?php

namespace App\Domain\Fleet\Notifications;

use App\Domain\Fleet\Enums\DriverCheckStatus;
use App\Domain\Fleet\Models\DriverCheck;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class DriverCheckDecided extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public DriverCheck $check) {}

    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        if ($this->check->status === DriverCheckStatus::Approved) {
            return (new MailMessage)
                ->subject('You can borrow an ESIAYI courtesy car')
                ->line('Your driver check is approved until '.$this->check->approved_until->format('j F Y').'.')
                ->line('Tick "I need a courtesy car" when you book a job at a detailer\'s unit.');
        }

        return (new MailMessage)
            ->subject('About your courtesy car driver check')
            ->line('We couldn\'t approve your driver check this time.')
            ->line('Reason: '.$this->check->rejection_reason)
            ->action('See your driver check', route('driver-check'));
    }
}
