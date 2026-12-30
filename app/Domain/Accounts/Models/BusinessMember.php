<?php

namespace App\Domain\Accounts\Models;

use App\Domain\Accounts\Enums\MemberRole;
use Illuminate\Database\Eloquent\Relations\Pivot;

class BusinessMember extends Pivot
{
    protected $table = 'business_members';

    public $incrementing = true;

    protected function casts(): array
    {
        return [
            'role' => MemberRole::class,
        ];
    }
}
