<?php

namespace App\Domain\Scheduling\Enums;

enum StationKind: string
{
    case Van = 'van';
    case Bay = 'bay';

    public function label(): string
    {
        return match ($this) {
            self::Van => 'Van (mobile jobs)',
            self::Bay => 'Bay (jobs at your unit)',
        };
    }
}
