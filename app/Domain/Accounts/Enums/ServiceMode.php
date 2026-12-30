<?php

namespace App\Domain\Accounts\Enums;

enum ServiceMode: string
{
    case Mobile = 'mobile';
    case Unit = 'unit';
    case Both = 'both';

    public function label(): string
    {
        return match ($this) {
            self::Mobile => "At the customer's address",
            self::Unit => 'At our unit',
            self::Both => 'Both',
        };
    }
}
