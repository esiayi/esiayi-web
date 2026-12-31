<?php

namespace App\Domain\Catalogue\Models;

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Accounts\Models\DetailerBusiness;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

#[Fillable(['detailer_business_id', 'parent_service_id', 'service_category_id', 'name', 'level_name', 'description', 'mode', 'is_active'])]
class Service extends Model
{
    public const BASE_LEVEL = 'Standard';

    protected static function booted(): void
    {
        // A level belongs to the same business, type of service and way of working as its base service.
        static::saving(function (self $service) {
            if ($service->parent_service_id && $parent = self::find($service->parent_service_id)) {
                $service->fill([
                    'detailer_business_id' => $parent->detailer_business_id,
                    'service_category_id' => $parent->service_category_id,
                    'mode' => $parent->mode,
                    'name' => trim("{$parent->name} {$service->level_name}"),
                ]);
                $service->is_active ??= $parent->is_active;
            }
        });

        static::saved(function (self $service) {
            if ($service->parent_service_id === null) {
                foreach ($service->levels()->get() as $level) {
                    $level->save();
                }
            }
        });
    }

    protected function casts(): array
    {
        return [
            'mode' => ServiceMode::class,
            'is_active' => 'boolean',
        ];
    }

    /** @return BelongsTo<DetailerBusiness, $this> */
    public function business(): BelongsTo
    {
        return $this->belongsTo(DetailerBusiness::class, 'detailer_business_id');
    }

    /** @return BelongsTo<ServiceCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    /** @return HasMany<ServicePrice, $this> */
    public function prices(): HasMany
    {
        return $this->hasMany(ServicePrice::class);
    }

    /** @return BelongsToMany<AddOn, $this> */
    public function addOns(): BelongsToMany
    {
        return $this->belongsToMany(AddOn::class);
    }

    /** @return BelongsTo<Service, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_service_id');
    }

    /** Higher levels of this service, such as Advanced. @return HasMany<Service, $this> */
    public function levels(): HasMany
    {
        return $this->hasMany(self::class, 'parent_service_id')->orderBy('id');
    }

    /** The service's own level name, or the base level's. */
    public function levelLabel(): string
    {
        return $this->level_name ?: self::BASE_LEVEL;
    }

    /** The base service with its levels, in the order customers see them. @return Collection<int, Service> */
    public function withLevels(): Collection
    {
        $base = $this->parent_service_id ? $this->parent : $this;

        return collect([$base])->merge($base->levels);
    }
}
