<?php

namespace App\Support\Sms;

use Illuminate\Notifications\Notification;

/** The "sms" notification channel. Notifications give a toSms() text; people without a UK mobile number are skipped. */
final class SmsChannel
{
    public function send(object $notifiable, Notification $notification): void
    {
        $to = PhoneNumber::ukMobile($notifiable->routeNotificationFor('sms', $notification));

        if ($to === null || ! method_exists($notification, 'toSms')) {
            return;
        }

        $text = trim((string) $notification->toSms($notifiable));

        if ($text !== '') {
            app(SmsSender::class)->send($to, $text);
        }
    }
}
