<?php

namespace App\Domain\Fleet\Support;

use App\Domain\Fleet\Enums\RentalStatus;
use App\Domain\Fleet\Models\FleetVehicle;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** Which courtesy cars are free, road legal, for the window around a job. The rentals constraint is the guarantee. */
final class FleetAvailability
{
    /** @return array{starts_at: CarbonImmutable, ends_at: CarbonImmutable, blocked_until: CarbonImmutable} */
    public static function window(CarbonImmutable $jobStart, CarbonImmutable $jobEnd): array
    {
        $ends = $jobEnd->addMinutes(config('fleet.return_after_minutes'));

        return [
            'starts_at' => $jobStart->subMinutes(config('fleet.pickup_before_minutes')),
            'ends_at' => $ends,
            'blocked_until' => $ends->addMinutes(config('fleet.cleaning_minutes')),
        ];
    }

    /** @return Collection<int, FleetVehicle> */
    public static function freeCars(CarbonImmutable $jobStart, CarbonImmutable $jobEnd): Collection
    {
        if (! config('fleet.enabled')) {
            return collect();
        }

        $w = self::window($jobStart, $jobEnd);

        return FleetVehicle::query()
            ->roadLegalUntil($w['ends_at'])
            ->whereDoesntHave('rentals', fn ($q) => $q
                ->whereIn('status', RentalStatus::blocking())
                ->where('starts_at', '<', $w['blocked_until'])
                ->where('blocked_until', '>', $w['starts_at']))
            ->orderBy('id')
            ->get();
    }
}
