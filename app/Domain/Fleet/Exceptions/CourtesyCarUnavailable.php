<?php

namespace App\Domain\Fleet\Exceptions;

use App\Domain\Bookings\Exceptions\BookingNotAllowed;

class CourtesyCarUnavailable extends BookingNotAllowed
{
    public function __construct()
    {
        parent::__construct('There\'s no courtesy car free at that time any more. Pick another time, or book without one.');
    }
}
