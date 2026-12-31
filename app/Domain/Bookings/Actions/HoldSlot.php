<?php

namespace App\Domain\Bookings\Actions;

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Bookings\Enums\BookingItemKind;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Exceptions\BookingNotAllowed;
use App\Domain\Bookings\Exceptions\SlotTaken;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Bookings\Support\Availability;
use App\Domain\Bookings\Support\Quote;
use App\Domain\Catalogue\Models\Service;
use App\Domain\Fleet\Actions\ReserveCourtesyCar;
use App\Domain\Payments\Support\FeePolicy;
use App\Domain\Scheduling\Models\Station;
use App\Domain\Vehicles\Models\Vehicle;
use App\Models\User;
use App\Support\Postcodes;
use Carbon\CarbonImmutable;
use Illuminate\Database\QueryException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;

/** Reserves a van or bay for a customer while they pay. Prices and times are worked out here, never taken from the browser. */
final class HoldSlot
{
    private const EXCLUSION_VIOLATION = '23P01';

    // Advisory lock namespaces. Always taken in this order: the business, then the fleet.
    private const LOCK_BUSINESS = 1;

    private const LOCK_FLEET = 2;

    public function __construct(private ExpireHolds $expireHolds, private ReserveCourtesyCar $reserveCar) {}

    /**
     * @param  list<int|string>  $addOnIds
     * @param  array{address_line_1?: ?string, address_line_2?: ?string, town?: ?string, postcode?: ?string}  $address
     */
    public function __invoke(
        User $customer,
        Service $service,
        Vehicle $vehicle,
        ServiceMode $mode,
        CarbonImmutable $startsAt,
        array $addOnIds = [],
        array $address = [],
        ?string $notes = null,
        bool $courtesyCar = false,
        bool $viaOwnLink = false,
    ): Booking {
        $business = $service->business;

        if (! $business->isBookable() || ! $service->is_active) {
            throw new BookingNotAllowed('This detailer is not taking bookings right now.');
        }

        if ($mode === ServiceMode::Both || ! $service->mode->allows($mode) || ! $business->service_mode->allows($mode)) {
            throw new BookingNotAllowed("{$service->name} isn't done that way.");
        }

        if ($business->hasBlocked($customer)) {
            throw new BookingNotAllowed('This detailer can\'t take your booking. Try another detailer nearby.');
        }

        if ($vehicle->user_id !== $customer->id) {
            throw new BookingNotAllowed('Choose one of your own cars.');
        }

        $activeHolds = Booking::where('customer_id', $customer->id)->blocking()->where('status', BookingStatus::PendingPayment)->count();
        if ($activeHolds >= config('bookings.max_active_holds')) {
            throw new BookingNotAllowed('You already have times held. Pay for them or let them go first.');
        }

        if ($courtesyCar) {
            $this->checkCourtesyCar($customer, $mode, $startsAt);
        }

        $quote = Quote::make($service, $vehicle->size_class, $addOnIds);
        $carPence = $courtesyCar ? config('fleet.price_pence') : 0;
        // ESIAYI's fee and the detailer's share come from the detailing only; the courtesy car is ESIAYI's.
        $feeKind = FeePolicy::kind($customer, $business, $viaOwnLink);
        $feePercent = FeePolicy::percent($feeKind);
        $fee = (int) round($quote->totalPence() * $feePercent / 100);
        $location = $mode === ServiceMode::Mobile ? $this->checkAddress($business->latitude, $business->longitude, $business->coverage_miles, $address) : null;

        $stationIds = Availability::for($business, $mode)->stationsFreeAt($startsAt, $quote->durationMin());

        foreach ($stationIds as $stationId) {
            try {
                return DB::transaction(function () use ($stationId, $customer, $business, $service, $vehicle, $mode, $startsAt, $quote, $address, $location, $notes, $courtesyCar, $carPence, $fee, $feeKind, $feePercent) {
                    // Holds for one business, and for the shared fleet, queue here instead of colliding in the
                    // exclusion constraints, where simultaneous clashing inserts deadlock. The constraints stay the guarantee.
                    DB::select('SELECT pg_advisory_xact_lock(?, ?)', [self::LOCK_BUSINESS, $business->id]);
                    if ($courtesyCar) {
                        DB::select('SELECT pg_advisory_xact_lock(?, ?)', [self::LOCK_FLEET, 0]);
                    }

                    ($this->expireHolds)($stationId);

                    $station = Station::findOrFail($stationId);
                    $endsAt = $startsAt->addMinutes($quote->durationMin());

                    $booking = Booking::create([
                        'customer_id' => $customer->id,
                        'detailer_business_id' => $business->id,
                        'station_id' => $station->id,
                        'service_id' => $service->id,
                        'customer_vehicle_id' => $vehicle->id,
                        'vehicle_registration' => $vehicle->registration,
                        'vehicle_description' => $vehicle->description(),
                        'size_class' => $vehicle->size_class,
                        'size_unsure' => (bool) $vehicle->size_unsure,
                        'mode' => $mode,
                        'status' => BookingStatus::PendingPayment,
                        'starts_at' => $startsAt,
                        'ends_at' => $endsAt,
                        'blocked_until' => $endsAt->addMinutes($station->travel_buffer_min),
                        'hold_expires_at' => now()->addMinutes(config('bookings.hold_minutes')),
                        'duration_min' => $quote->durationMin(),
                        'total_pence' => $quote->totalPence() + $carPence,
                        'fee_pence' => $fee,
                        'fee_kind' => $feeKind,
                        'fee_percent' => $feePercent,
                        'detailer_share_pence' => $quote->totalPence() - $fee,
                        'address_line_1' => $location ? trim($address['address_line_1']) : null,
                        'address_line_2' => $location ? (trim($address['address_line_2'] ?? '') ?: null) : null,
                        'town' => $location ? (trim($address['town'] ?? '') ?: null) : null,
                        'postcode' => $location ? Postcodes::normalise($address['postcode']) : null,
                        'latitude' => $location['latitude'] ?? null,
                        'longitude' => $location['longitude'] ?? null,
                        'customer_notes' => trim((string) $notes) ?: null,
                    ]);

                    $booking->items()->createMany($quote->items);

                    if ($courtesyCar) {
                        ($this->reserveCar)($booking);
                        $booking->items()->create(['kind' => BookingItemKind::CourtesyCar, 'name' => 'Courtesy car', 'price_pence' => $carPence, 'duration_min' => 0]);
                    }
                    $booking->events()->create(['to_status' => BookingStatus::PendingPayment, 'actor_id' => $customer->id]);

                    return $booking;
                }, attempts: 3);
            } catch (QueryException $e) {
                if ($e->getCode() !== self::EXCLUSION_VIOLATION) {
                    throw $e;
                }
                // Someone took this station in the meantime; try the next one.
            }
        }

        throw new SlotTaken;
    }

    private function checkCourtesyCar(User $customer, ServiceMode $mode, CarbonImmutable $startsAt): void
    {
        if (! config('fleet.enabled') || $mode !== ServiceMode::Unit) {
            throw new BookingNotAllowed('Courtesy cars are only for jobs at a detailer\'s unit.');
        }

        if (! $customer->latestDriverCheck()?->isValidOn($startsAt)) {
            throw new BookingNotAllowed('You need an approved driver check to borrow a courtesy car.');
        }
    }

    /** @return array{latitude: float, longitude: float} */
    private function checkAddress(?float $baseLat, ?float $baseLng, ?int $coverageMiles, array $address): array
    {
        if (blank($address['address_line_1'] ?? null) || blank($address['postcode'] ?? null) || ! Postcodes::isValid($address['postcode'])) {
            throw new BookingNotAllowed('Add the address where the car will be.');
        }

        try {
            $location = Postcodes::locate($address['postcode']);
        } catch (ConnectionException|RequestException) {
            throw new BookingNotAllowed("We couldn't check that postcode just now. Try again in a minute.");
        }

        if ($location === null) {
            throw new BookingNotAllowed("We couldn't find that postcode.");
        }

        if (Postcodes::milesBetween($baseLat, $baseLng, $location['latitude'], $location['longitude']) > $coverageMiles) {
            throw new BookingNotAllowed("That address is outside this detailer's area.");
        }

        return $location;
    }
}
