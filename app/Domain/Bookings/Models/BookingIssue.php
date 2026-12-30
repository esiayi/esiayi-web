<?php

namespace App\Domain\Bookings\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A problem the customer reported after the job. While one is open the detailer's payout waits. */
#[Fillable(['raised_by', 'description', 'status', 'resolution', 'refund_pence', 'resolved_by', 'resolved_at'])]
class BookingIssue extends Model
{
    protected function casts(): array
    {
        return ['refund_pence' => 'integer', 'resolved_at' => 'immutable_datetime'];
    }

    public function isOpen(): bool
    {
        return $this->status === 'open';
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** @return BelongsTo<User, $this> */
    public function raiser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'raised_by');
    }
}
