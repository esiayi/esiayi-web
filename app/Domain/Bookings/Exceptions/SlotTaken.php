<?php

namespace App\Domain\Bookings\Exceptions;

use DomainException;

class SlotTaken extends DomainException
{
    public function __construct()
    {
        parent::__construct('Someone has just booked that time. Pick another.');
    }
}
