<?php

namespace App\Domain\Catalogue\Models;

use App\Domain\Accounts\Models\DetailerBusiness;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['detailer_business_id', 'name', 'description', 'price_pence', 'duration_min', 'is_active'])]
class AddOn extends Model
{
    protected function casts(): array
    {
        return [
            'price_pence' => 'integer',
            'duration_min' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<DetailerBusiness, $this> */
    public function business(): BelongsTo
    {
        return $this->belongsTo(DetailerBusiness::class, 'detailer_business_id');
    }

    /** @return BelongsToMany<Service, $this> */
    public function services(): BelongsToMany
    {
        return $this->belongsToMany(Service::class);
    }
}
