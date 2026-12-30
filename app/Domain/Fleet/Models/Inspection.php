<?php

namespace App\Domain\Fleet\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** The state of a courtesy car at handover or return: photos, fuel, mileage and any damage. */
#[Fillable(['stage', 'fuel_eighths', 'mileage', 'photos', 'damage_found', 'notes', 'inspected_by'])]
class Inspection extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['photos' => 'array', 'damage_found' => 'boolean', 'fuel_eighths' => 'integer', 'mileage' => 'integer'];
    }

    /** @return BelongsTo<Rental, $this> */
    public function rental(): BelongsTo
    {
        return $this->belongsTo(Rental::class);
    }
}
