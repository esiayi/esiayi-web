<?php

namespace Tests\Fakes;

use App\Support\Sms\SmsSender;

final class FakeSms implements SmsSender
{
    /** @var list<array{to: string, text: string}> */
    public array $sent = [];

    public function send(string $to, string $text): void
    {
        $this->sent[] = ['to' => $to, 'text' => $text];
    }

    /** @return list<string> */
    public function textsTo(string $to): array
    {
        return array_values(array_map(fn ($m) => $m['text'], array_filter($this->sent, fn ($m) => $m['to'] === $to)));
    }
}
