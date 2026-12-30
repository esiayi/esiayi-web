<?php

namespace App\Domain\Fleet\Jobs;

use App\Domain\Fleet\Enums\RentalStatus;
use App\Domain\Fleet\Models\FleetVehicle;
use App\Domain\Payments\Support\Staff;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Daily: warns staff before an MOT, insurance or tax date, and takes a car off the road when one passes. */
class CheckFleetCompliance implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        foreach (FleetVehicle::where('on_road', true)->get() as $car) {
            [$what, $due] = $car->nextDue();

            if ($due->lessThan(today())) {
                $car->update(['on_road' => false]);
                $affected = $car->rentals()->where('status', RentalStatus::Reserved)->with('booking')->get();

                Staff::alert("{$car->registration} is off the road: {$what} ran out", array_filter([
                    "Its {$what} was due on {$due->format('j F Y')}. It won't be offered to customers until it's sorted and put back on the road.",
                    $affected->isNotEmpty() ? 'Swap the car on these bookings: '.$affected->map(fn ($r) => $r->booking->reference)->join(', ').'.' : null,
                ]));

                continue;
            }

            $warnBy = today()->addDays(config('fleet.compliance_warn_days'));
            $warnedRecently = $car->compliance_warned_on?->isAfter(today()->subDays(7));

            if ($due->lessThanOrEqualTo($warnBy) && ! $warnedRecently) {
                $car->update(['compliance_warned_on' => today()]);
                Staff::alert("{$car->registration}: {$what} due on {$due->format('j F Y')}", [
                    "Book it in before then, or the car comes off the road on {$due->addDay()->format('j F')}.",
                ]);
            }
        }
    }
}
