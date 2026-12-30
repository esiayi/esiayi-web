<?php

namespace App\Domain\Payments\Models;

use App\Domain\Bookings\Models\Booking;
use App\Domain\Payments\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['booking_id', 'stripe_payment_intent_id', 'stripe_charge_id', 'amount_pence', 'refunded_pence', 'status', 'failure_message', 'paid_at', 'disputed_at'])]
class Payment extends Model
{
    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'amount_pence' => 'integer',
            'refunded_pence' => 'integer',
            'paid_at' => 'immutable_datetime',
            'disputed_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** @return HasMany<Refund, $this> */
    public function refunds(): HasMany
    {
        return $this->hasMany(Refund::class);
    }

    public function refundablePence(): int
    {
        return $this->status->isPaid() ? $this->amount_pence - $this->refunded_pence : 0;
    }
}
