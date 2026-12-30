<?php

namespace App\Domain\Scheduling\Models;

use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Scheduling\Enums\StationKind;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['detailer_business_id', 'name', 'kind', 'travel_buffer_min', 'is_active'])]
class Station extends Model
{
    protected function casts(): array
    {
        return [
            'kind' => StationKind::class,
            'travel_buffer_min' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<DetailerBusiness, $this> */
    public function business(): BelongsTo
    {
        return $this->belongsTo(DetailerBusiness::class, 'detailer_business_id');
    }

    /** @return HasMany<OpeningHour, $this> */
    public function openingHours(): HasMany
    {
        return $this->hasMany(OpeningHour::class);
    }
}
