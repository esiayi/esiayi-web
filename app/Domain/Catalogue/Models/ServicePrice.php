<?php

namespace App\Domain\Catalogue\Models;

use App\Domain\Catalogue\Enums\SizeClass;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['size_class', 'price_pence', 'duration_min'])]
class ServicePrice extends Model
{
    protected function casts(): array
    {
        return [
            'size_class' => SizeClass::class,
            'price_pence' => 'integer',
            'duration_min' => 'integer',
        ];
    }

    /** @return BelongsTo<Service, $this> */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }
}
