<?php

namespace App\Domain\Fleet\Models;

use App\Domain\Vehicles\Models\Vehicle;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One of ESIAYI's own courtesy cars. */
#[Fillable(['registration', 'make_model', 'gearbox', 'seats', 'fuel_type', 'mileage', 'mot_due', 'insurance_due', 'tax_due', 'on_road', 'compliance_warned_on', 'notes'])]
class FleetVehicle extends Model
{
    protected static function booted(): void
    {
        static::saving(fn (self $car) => $car->registration = Vehicle::normaliseRegistration($car->registration));
    }

    protected function casts(): array
    {
        return [
            'seats' => 'integer',
            'mileage' => 'integer',
            'mot_due' => 'immutable_date',
            'insurance_due' => 'immutable_date',
            'tax_due' => 'immutable_date',
            'on_road' => 'boolean',
            'compliance_warned_on' => 'immutable_date',
        ];
    }

    /** On the road, with MOT, insurance and tax all good past the given moment. */
    public function scopeRoadLegalUntil(Builder $query, CarbonInterface $until): void
    {
        $date = $until->toDateString();

        $query->where('on_road', true)
            ->where('mot_due', '>=', $date)
            ->where('insurance_due', '>=', $date)
            ->where('tax_due', '>=', $date);
    }

    /** The earliest of the MOT, insurance and tax dates, and which one it is. */
    public function nextDue(): array
    {
        return collect(['MOT' => $this->mot_due, 'insurance' => $this->insurance_due, 'tax' => $this->tax_due])
            ->sort()
            ->map(fn ($date, $what) => [$what, $date])
            ->first();
    }

    /** @return HasMany<Rental, $this> */
    public function rentals(): HasMany
    {
        return $this->hasMany(Rental::class);
    }

    public function label(): string
    {
        return "{$this->make_model} ({$this->registration})";
    }
}
