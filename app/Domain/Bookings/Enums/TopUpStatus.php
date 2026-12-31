<?php

namespace App\Domain\Bookings\Enums;

enum TopUpStatus: string
{
    case Pending = 'pending';
    case Paid = 'paid';
    case Waived = 'waived';
}
