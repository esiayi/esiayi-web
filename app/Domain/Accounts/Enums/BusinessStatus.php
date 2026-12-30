<?php

namespace App\Domain\Accounts\Enums;

enum BusinessStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Suspended = 'suspended';
}
