<?php

namespace App\Domain\Bookings\Models;

use App\Domain\Bookings\Enums\TopUpStatus;
use App\Domain\Catalogue\Enums\SizeClass;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'booking_id', 'from_size', 'to_size', 'amount_pence', 'fee_pence', 'detailer_share_pence', 'status',
    'stripe_payment_intent_id', 'stripe_charge_id', 'stripe_transfer_id', 'requested_by', 'paid_at', 'waived_at',
])]
class SizeTopUp extends Model
{
    protected function casts(): array
    {
        return [
            'from_size' => SizeClass::class,
            'to_size' => SizeClass::class,
            'status' => TopUpStatus::class,
            'amount_pence' => 'integer',
            'fee_pence' => 'integer',
            'detailer_share_pence' => 'integer',
            'paid_at' => 'immutable_datetime',
            'waived_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** @return BelongsTo<User, $this> */
    public function requester(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
