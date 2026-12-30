<?php

namespace App\Domain\Fleet\Models;

use App\Domain\Bookings\Models\Booking;
use App\Domain\Fleet\Enums\RentalStatus;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'booking_id', 'fleet_vehicle_id', 'customer_id', 'status', 'starts_at', 'ends_at', 'blocked_until',
    'price_pence', 'deposit_pence', 'deposit_intent_id', 'deposit_status', 'deposit_held_at', 'damage_charged_pence',
    'agreement_signed_name', 'agreement_signed_at', 'checked_out_at', 'returned_at',
])]
class Rental extends Model
{
    protected function casts(): array
    {
        return [
            'status' => RentalStatus::class,
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'blocked_until' => 'immutable_datetime',
            'deposit_held_at' => 'immutable_datetime',
            'agreement_signed_at' => 'immutable_datetime',
            'checked_out_at' => 'immutable_datetime',
            'returned_at' => 'immutable_datetime',
            'price_pence' => 'integer',
            'deposit_pence' => 'integer',
            'damage_charged_pence' => 'integer',
        ];
    }

    public function moveTo(RentalStatus $to): void
    {
        if (! $this->status->canBecome($to)) {
            throw new DomainException("A rental can't go from {$this->status->value} to {$to->value}.");
        }

        $this->update(['status' => $to]);
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** @return BelongsTo<FleetVehicle, $this> */
    public function car(): BelongsTo
    {
        return $this->belongsTo(FleetVehicle::class, 'fleet_vehicle_id');
    }

    /** @return BelongsTo<User, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /** @return HasMany<Inspection, $this> */
    public function inspections(): HasMany
    {
        return $this->hasMany(Inspection::class);
    }
}
