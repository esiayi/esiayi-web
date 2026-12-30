<?php

namespace App\Domain\Accounts\Enums;

enum MemberRole: string
{
    case Owner = 'owner';
    case Staff = 'staff';
}
