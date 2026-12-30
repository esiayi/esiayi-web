<?php

namespace App\Domain\Bookings\Models;

use App\Domain\Bookings\Enums\BookingItemKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['kind', 'name', 'price_pence', 'duration_min', 'add_on_id'])]
class BookingItem extends Model
{
    protected function casts(): array
    {
        return [
            'kind' => BookingItemKind::class,
            'price_pence' => 'integer',
            'duration_min' => 'integer',
        ];
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
