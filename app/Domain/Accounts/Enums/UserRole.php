<?php

namespace App\Domain\Accounts\Enums;

enum UserRole: string
{
    case Customer = 'customer';
    case Detailer = 'detailer';
    case Staff = 'staff';

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Customer',
            self::Detailer => 'Detailer',
            self::Staff => 'ESIAYI staff',
        };
    }
}
