<?php

namespace App\Domain\Bookings\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['booking_id', 'sender_id', 'sender_role', 'body', 'read_at'])]
class BookingMessage extends Model
{
    public const CUSTOMER = 'customer';

    public const DETAILER = 'detailer';

    public const STAFF = 'staff';

    protected function casts(): array
    {
        return ['read_at' => 'immutable_datetime'];
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }

    /** @return BelongsTo<User, $this> */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }
}
