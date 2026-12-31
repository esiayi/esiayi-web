<?php

namespace App\Support\Sms;

use Illuminate\Support\Facades\Log;

/** Writes texts to the log instead of sending them, until an SMS provider is set up. */
final class LogSmsSender implements SmsSender
{
    public function send(string $to, string $text): void
    {
        Log::info('SMS to '.PhoneNumber::mask($to).': '.$text);
    }
}
