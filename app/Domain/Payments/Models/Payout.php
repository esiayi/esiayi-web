<?php

namespace App\Domain\Payments\Models;

use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Bookings\Models\Booking;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['booking_id', 'detailer_business_id', 'stripe_transfer_id', 'amount_pence', 'reversed_pence'])]
class Payout extends Model
{
    protected function casts(): array
    {
        return ['amount_pence' => 'integer', 'reversed_pence' => 'integer'];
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
}
