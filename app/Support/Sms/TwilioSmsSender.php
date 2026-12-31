<?php

namespace App\Support\Sms;

use Illuminate\Support\Facades\Http;

/** Sends through Twilio's Messages API. */
final class TwilioSmsSender implements SmsSender
{
    public function __construct(
        private readonly string $accountSid,
        private readonly string $authToken,
        private readonly string $from,
        private readonly ?string $messagingServiceSid = null,
    ) {}

    public function send(string $to, string $text): void
    {
        Http::asForm()
            ->withBasicAuth($this->accountSid, $this->authToken)
            ->timeout(10)
            ->post("https://api.twilio.com/2010-04-01/Accounts/{$this->accountSid}/Messages.json", array_filter([
                'To' => $to,
                'Body' => $text,
                'MessagingServiceSid' => $this->messagingServiceSid,
                'From' => $this->messagingServiceSid ? null : $this->from,
            ]))
            ->throw();
    }
}
