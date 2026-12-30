<?php

namespace App\Domain\Reviews\Models;

use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Bookings\Models\Booking;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One per completed booking, so every review comes from a real, paid job. */
#[Fillable(['booking_id', 'detailer_business_id', 'customer_id', 'rating', 'comment', 'hidden_at'])]
class Review extends Model
{
    protected function casts(): array
    {
        return ['rating' => 'integer', 'hidden_at' => 'immutable_datetime'];
    }

    public function scopeVisible(Builder $query): void
    {
        $query->whereNull('hidden_at');
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** @return BelongsTo<DetailerBusiness, $this> */
    public function business(): BelongsTo
    {
        return $this->belongsTo(DetailerBusiness::class, 'detailer_business_id');
    }

    /** @return BelongsTo<User, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }
}
