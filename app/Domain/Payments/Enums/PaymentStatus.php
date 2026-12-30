<?php

namespace App\Domain\Payments\Enums;

enum PaymentStatus: string
{
    case Pending = 'pending';
    case Succeeded = 'succeeded';
    case PartiallyRefunded = 'partially_refunded';
    case Refunded = 'refunded';

    public function isPaid(): bool
    {
        return $this !== self::Pending;
    }
}
