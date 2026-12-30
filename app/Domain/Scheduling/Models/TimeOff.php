<?php

namespace App\Domain\Scheduling\Models;

use App\Domain\Accounts\Models\DetailerBusiness;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A blocked period. With no station it applies to the whole business. */
#[Fillable(['detailer_business_id', 'station_id', 'starts_at', 'ends_at', 'reason'])]
class TimeOff extends Model
{
    protected $table = 'time_off';

    protected function casts(): array
    {
        return [
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
        ];
    }

    /** @return BelongsTo<DetailerBusiness, $this> */
    public function business(): BelongsTo
    {
        return $this->belongsTo(DetailerBusiness::class, 'detailer_business_id');
    }

    /** @return BelongsTo<Station, $this> */
    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }
}
