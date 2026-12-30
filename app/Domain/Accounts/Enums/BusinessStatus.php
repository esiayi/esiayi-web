<?php

namespace App\Domain\Accounts\Enums;

enum BusinessStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Suspended = 'suspended';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Waiting for review',
            self::Approved => 'Approved',
            self::Rejected => 'Rejected',
            self::Suspended => 'Suspended',
        };
    }

    public function canBecome(self $next): bool
    {
        return match ($next) {
            self::Approved => in_array($this, [self::Pending, self::Rejected, self::Suspended], true),
            self::Rejected => $this === self::Pending,
            self::Suspended => $this === self::Approved,
            self::Pending => false,
        };
    }
}
