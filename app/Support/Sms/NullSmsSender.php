<?php

namespace App\Support\Sms;

final class NullSmsSender implements SmsSender
{
    public function send(string $to, string $text): void {}
}
