<?php

namespace App\Domain\Bookings\Enums;

enum BookingItemKind: string
{
    case Service = 'service';
    case AddOn = 'add_on';
    case CourtesyCar = 'courtesy_car';
}
