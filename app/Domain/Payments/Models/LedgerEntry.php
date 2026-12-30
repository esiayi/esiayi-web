<?php

namespace App\Domain\Payments\Models;

use App\Domain\Bookings\Models\Booking;
use App\Domain\Payments\Enums\LedgerType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['booking_id', 'type', 'amount_pence', 'stripe_id', 'occurred_at'])]
class LedgerEntry extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'type' => LedgerType::class,
            'amount_pence' => 'integer',
            'occurred_at' => 'immutable_datetime',
        ];
    }

    /** Writes the entry once; Stripe ids are unique per type, so a retried job can't double count. */
    public static function record(Booking $booking, LedgerType $type, int $amountPence, string $stripeId, ?\DateTimeInterface $occurredAt = null): void
    {
        static::query()->insertOrIgnore([
            'booking_id' => $booking->id,
            'type' => $type->value,
            'amount_pence' => $amountPence,
            'stripe_id' => $stripeId,
            'occurred_at' => $occurredAt ?? now(),
            'created_at' => now(),
        ]);
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
