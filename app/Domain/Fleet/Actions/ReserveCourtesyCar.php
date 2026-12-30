<?php

namespace App\Domain\Fleet\Actions;

use App\Domain\Bookings\Models\Booking;
use App\Domain\Fleet\Enums\RentalStatus;
use App\Domain\Fleet\Exceptions\CourtesyCarUnavailable;
use App\Domain\Fleet\Models\Rental;
use App\Domain\Fleet\Support\FleetAvailability;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/** Puts a free courtesy car aside for a booking. Runs inside the booking's transaction. */
final class ReserveCourtesyCar
{
    private const EXCLUSION_VIOLATION = '23P01';

    public function __invoke(Booking $booking): Rental
    {
        $window = FleetAvailability::window($booking->starts_at, $booking->ends_at);

        foreach (FleetAvailability::freeCars($booking->starts_at, $booking->ends_at) as $car) {
            try {
                // A savepoint, so a clash with someone else's hire doesn't abort the booking's transaction.
                return DB::transaction(fn () => Rental::create([
                    'booking_id' => $booking->id,
                    'fleet_vehicle_id' => $car->id,
                    'customer_id' => $booking->customer_id,
                    'status' => RentalStatus::Reserved,
                    ...$window,
                    'price_pence' => config('fleet.price_pence'),
                    'deposit_pence' => config('fleet.deposit_pence'),
                ]));
            } catch (QueryException $e) {
                if ($e->getCode() !== self::EXCLUSION_VIOLATION) {
                    throw $e;
                }
            }
        }

        throw new CourtesyCarUnavailable;
    }
}
