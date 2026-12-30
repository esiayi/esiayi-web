<?php

namespace App\Domain\Bookings\Exceptions;

use DomainException;

/** A booking request that breaks a rule. The message is safe to show the customer. */
class BookingNotAllowed extends DomainException {}
