<?php

namespace App\Domain\Fleet\Enums;

enum DriverCheckStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Being checked',
            self::Approved => 'Approved',
            self::Rejected => 'Not approved',
        };
    }
}
