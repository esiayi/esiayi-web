<?php

namespace App\Support\Sms;

interface SmsSender
{
    /** @param  string  $to  an E.164 number, such as +447700900123 */
    public function send(string $to, string $text): void;
}
