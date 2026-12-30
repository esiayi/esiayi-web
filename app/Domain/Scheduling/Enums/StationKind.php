<?php

namespace App\Domain\Scheduling\Enums;

use App\Domain\Accounts\Enums\ServiceMode;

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

    /** Mobile jobs go on vans, unit jobs on bays. */
    public static function forMode(ServiceMode $mode): self
    {
        return match ($mode) {
            ServiceMode::Mobile => self::Van,
            ServiceMode::Unit => self::Bay,
            ServiceMode::Both => throw new \InvalidArgumentException('A job happens in one place.'),
        };
    }
}
