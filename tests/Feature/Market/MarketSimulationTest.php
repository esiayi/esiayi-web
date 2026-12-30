<?php

use App\Domain\Accounts\Enums\MemberRole;
use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Bookings\Actions\CancelBooking;
use App\Domain\Bookings\Actions\HoldSlot;
use App\Domain\Bookings\Actions\JobProgress;
use App\Domain\Bookings\Actions\ReportProblem;
use App\Domain\Bookings\Actions\ResolveIssue;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Exceptions\BookingNotAllowed;
use App\Domain\Bookings\Exceptions\SlotTaken;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Bookings\Support\Availability;
use App\Domain\Bookings\Support\CancellationPolicy;
use App\Domain\Catalogue\Models\ServiceCategory;
use App\Domain\Fleet\Actions\CarHandover;
use App\Domain\Fleet\Enums\RentalStatus;
use App\Domain\Fleet\Models\Rental;
use App\Domain\Payments\Actions\PayDetailer;
use App\Domain\Payments\Actions\Reconcile;
use App\Domain\Payments\Actions\StartPayment;
use App\Domain\Payments\Actions\SyncPaymentIntent;
use App\Domain\Payments\Enums\LedgerType;
use App\Domain\Payments\Jobs\PayDetailers;
use App\Domain\Payments\Models\LedgerEntry;
use App\Domain\Payments\Models\Payout;
use App\Domain\Reviews\Actions\LeaveReview;
use App\Domain\Reviews\Models\Review;
use App\Domain\Search\FindDetailers;
use App\Models\User;
use App\Support\Postcodes;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

/*
 * A week of trading in a small London market, end to end through the real actions:
 * search, holds under contention, payment by webhook and by return page, abandoned holds,
 * courtesy cars, cancellations on both sides, the job day, damage, problems, reviews,
 * payouts and the nightly reconciliation. Then the rules that must always hold.
 */

function marketDetailer(string $name, ServiceMode $mode, float $lat, float $lng, ?int $coverage, int $vans, int $bays): DetailerBusiness
{
    $business = DetailerBusiness::factory()->approved()->create([
        'name' => $name, 'service_mode' => $mode, 'latitude' => $lat, 'longitude' => $lng, 'coverage_miles' => $coverage,
        'unit_address' => $mode->coversUnit() ? "1 {$name} Yard" : null, 'payouts_enabled' => true, 'stripe_account_id' => 'acct_'.Str::slug($name),
    ]);
    $business->addMember(User::factory()->detailer()->create(), MemberRole::Owner);
    $business->documents()->create(['type' => 'public_liability_insurance', 'path' => 'x.pdf', 'original_name' => 'x.pdf', 'expires_at' => now()->addYear()]);

    $category = ServiceCategory::firstOrCreate(['slug' => 'full-valet'], ['name' => 'Full valet']);
    $service = $business->services()->create(['service_category_id' => $category->id, 'name' => 'Full valet', 'mode' => $mode]);
    $base = mt_rand(55, 95) * 100;
    foreach (['small' => [0, 120], 'medium' => [1000, 150], 'large' => [2000, 180], 'extra_large' => [3000, 210]] as $size => [$extra, $minutes]) {
        $service->prices()->create(['size_class' => $size, 'price_pence' => $base + $extra, 'duration_min' => $minutes]);
    }
    $service->addOns()->attach($business->addOns()->create(['name' => 'Pet hair', 'price_pence' => 1500, 'duration_min' => 30]));

    foreach (range(1, $vans) as $n) {
        addStation($business, 'van', "Van {$n}", 30, '08:00', '18:00');
    }
    foreach ($bays ? range(1, $bays) : [] as $n) {
        addStation($business, 'bay', "Bay {$n}", 15, '08:00', '18:00');
    }

    return $business->refresh();
}

/** @return list<array{0: string, 1: list<int>}> every offered start in the next week */
function startsFor(DetailerBusiness $business, ServiceMode $mode, int $minutes): array
{
    $days = Availability::for($business, $mode)->between(today()->toDateString(), today()->addDays(6)->toDateString(), $minutes);

    return collect($days)->flatMap(fn ($starts) => collect($starts)->map(fn ($stations, $iso) => [$iso, $stations])->values())->values()->all();
}

beforeEach(function () {
    // MARKET_SEED replays a different week; the rules must hold for any of them.
    mt_srand((int) (getenv('MARKET_SEED') ?: 20270301));
    atLondonTime('2027-03-01 07:00'); // a Monday
    Notification::fake();
    config(['fleet.enabled' => true]);
    $this->stripe = fakeStripe();
    $this->staff = User::factory()->staff()->create();

    // Customers are scattered across central London; each has their own postcode.
    $this->coords = [];
    Http::fake(['api.postcodes.io/postcodes/*' => function ($request) {
        $postcode = Postcodes::normalise(urldecode(basename(parse_url($request->url(), PHP_URL_PATH))));
        [$lat, $lng] = $this->coords[$postcode] ?? [51.5007, -0.1246];

        return Http::response(['status' => 200, 'result' => ['latitude' => $lat, 'longitude' => $lng]]);
    }]);
});

it('runs a week of trading without breaking a single rule', function () {
    $market = [
        marketDetailer('Pimlico Shine', ServiceMode::Both, 51.4900, -0.1400, 6, vans: 2, bays: 1),
        marketDetailer('Hackney Hand Wash', ServiceMode::Mobile, 51.5450, -0.0550, 5, vans: 1, bays: 0),
        marketDetailer('Battersea Bay', ServiceMode::Unit, 51.4700, -0.1700, null, vans: 0, bays: 2),
        marketDetailer('Camden Valet', ServiceMode::Mobile, 51.5390, -0.1426, 4, vans: 1, bays: 0),
        marketDetailer('Greenwich Gloss', ServiceMode::Both, 51.4826, -0.0077, 5, vans: 1, bays: 1),
    ];
    $reading = marketDetailer('Reading Detailing', ServiceMode::Mobile, 51.4543, -0.9781, 8, vans: 1, bays: 0);
    fleetCar();
    fleetCar();

    $outcomes = ['held' => 0, 'paid' => 0, 'abandoned' => 0, 'with_car' => 0];

    // 1. Forty customers search near home and book something they like.
    foreach (range(1, 40) as $n) {
        $customer = User::factory()->customer()->create();
        $sizes = ['small', 'medium', 'large', 'extra_large', 'van'];
        $car = carFor($customer, $sizes[mt_rand(0, 4)], "CUS{$n}");
        $postcode = Postcodes::normalise("N{$n}1AA");
        $lat = 51.47 + mt_rand(0, 800) / 10000;
        $lng = -0.20 + mt_rand(0, 2000) / 10000;
        $this->coords[$postcode] = [$lat, $lng];
        if ($n % 2 === 0) {
            approvedDriver($customer);
        }

        $results = app(FindDetailers::class)($lat, $lng)->getCollection();

        // Search only ever shows bookable detailers who really cover the customer.
        expect($results->pluck('id'))->not->toContain($reading->id);
        foreach ($results as $business) {
            $miles = Postcodes::milesBetween($business->latitude, $business->longitude, $lat, $lng);
            $mobileOk = $business->service_mode->coversMobile() && $miles <= $business->coverage_miles;
            $unitOk = $business->service_mode->coversUnit() && $miles <= config('bookings.unit_search_radius_miles');
            expect($mobileOk || $unitOk)->toBeTrue("{$business->name} shown {$miles} miles away");
        }

        foreach ($results->shuffle(mt_rand()) as $listed) {
            $business = DetailerBusiness::find($listed->id);
            $service = $business->services()->with('prices')->sole();
            $price = $service->prices->firstWhere('size_class', $car->size_class);
            if (! $price) {
                continue; // Nobody valets vans here; try the next detailer.
            }

            $miles = Postcodes::milesBetween($business->latitude, $business->longitude, $lat, $lng);
            $mode = $business->service_mode->coversMobile() && $miles <= $business->coverage_miles ? ServiceMode::Mobile : ServiceMode::Unit;
            $wantsCar = $mode === ServiceMode::Unit && $customer->driverChecks()->exists() && mt_rand(1, 10) <= 6;
            $starts = startsFor($business, $mode, $price->duration_min);
            // Demand bunches into the first mornings, so customers compete for the same slots.
            $starts = array_slice($starts, 0, 12);
            shuffle($starts);

            $booking = null;
            foreach (array_slice($starts, 0, 4) as [$iso]) {
                try {
                    $booking = app(HoldSlot::class)($customer, $service, $car, $mode, CarbonImmutable::parse($iso), [],
                        $mode === ServiceMode::Mobile ? ['address_line_1' => "{$n} Test Street", 'postcode' => $postcode] : [], courtesyCar: $wantsCar);
                    break;
                } catch (SlotTaken) {
                    // Taken between looking and booking; try another time.
                } catch (BookingNotAllowed $e) {
                    $wantsCar = false; // No car free then; book without one.
                }
            }

            if (! $booking) {
                continue;
            }

            $outcomes['held']++;
            $outcomes['with_car'] += $booking->rental ? 1 : 0;

            if (mt_rand(1, 100) <= 85) {
                $intent = app(StartPayment::class)($booking);
                $paid = $this->stripe->succeed($intent->id);
                // Half are confirmed by Stripe's webhook, half by the page the customer comes back to.
                if ($n % 2 === 0) {
                    $this->call('POST', '/stripe/webhook', [], [], [], ['HTTP_STRIPE_SIGNATURE' => 'valid', 'CONTENT_TYPE' => 'application/json'],
                        json_encode(['id' => "evt_{$n}", 'object' => 'event', 'type' => 'payment_intent.succeeded', 'data' => ['object' => $paid->toArray()]]))->assertNoContent();
                } else {
                    app(SyncPaymentIntent::class)($paid);
                }
                $outcomes['paid']++;
            } else {
                $outcomes['abandoned']++;
            }
            break;
        }
    }

    // 2. A rush on one slot: six people want Camden Valet's first free start, and it has one van.
    $camden = $market[3];
    $service = $camden->services()->with('prices')->sole();
    [$firstStart] = startsFor($camden, ServiceMode::Mobile, $service->prices->firstWhere('size_class', 'small')->duration_min)[0];
    $winners = 0;
    foreach (range(1, 6) as $n) {
        $customer = User::factory()->customer()->create();
        $postcode = Postcodes::normalise("NW{$n}1AA");
        $this->coords[$postcode] = [51.5400, -0.1400];
        try {
            app(HoldSlot::class)($customer, $service, carFor($customer, 'small', "RUSH{$n}"), ServiceMode::Mobile, CarbonImmutable::parse($firstStart), [], ['address_line_1' => '1 Rush Road', 'postcode' => $postcode]);
            $winners++;
        } catch (SlotTaken) {
        }
    }
    expect($winners)->toBe(1);

    // 3. Abandoned holds run out and free their slots and cars.
    $this->travel(16)->minutes();
    $this->artisan('bookings:expire-holds');
    // The rush winner never paid either, so their hold goes too.
    expect(Booking::where('status', BookingStatus::PendingPayment)->count())->toBe(0)
        ->and(Booking::where('status', BookingStatus::Expired)->count())->toBe($outcomes['abandoned'] + $winners)
        ->and(Rental::where('status', RentalStatus::Reserved)->whereHas('booking', fn ($q) => $q->where('status', BookingStatus::Expired))->count())->toBe(0);

    $confirmed = Booking::with(['customer', 'business.owners', 'payment'])->where('status', BookingStatus::Confirmed)->orderBy('starts_at')->get();
    expect($confirmed->count())->toBeGreaterThan(20);

    // 4. Some plans change: two customers cancel early, one detailer drops a job, one customer cancels late.
    [$early1, $early2, $byDetailer, $late] = $confirmed->shuffle(mt_rand())->take(4)->values()->all();
    foreach ([$early1, $early2] as $b) {
        app(CancelBooking::class)($b, BookingStatus::CancelledByCustomer, $b->customer, 'Plans changed', CancellationPolicy::refundPence($b));
    }
    app(CancelBooking::class)($byDetailer, BookingStatus::CancelledByDetailer, $byDetailer->business->owners()->first(), 'Van off the road');

    // 5. The week happens, job by job, in time order.
    $owner = fn (Booking $b) => $b->business->owners()->first();
    $photos = ['fleet/front.jpg', 'fleet/back.jpg'];
    $damaged = 0;
    foreach (Booking::with(['customer', 'business.owners', 'rental.car', 'rental.customer', 'payment'])->where('status', BookingStatus::Confirmed)->orderBy('starts_at')->get() as $i => $booking) {
        if ($booking->is($late)) {
            $this->travelTo($booking->starts_at->subHours(5));
            app(CancelBooking::class)($booking, BookingStatus::CancelledByCustomer, $booking->customer, 'Something came up', CancellationPolicy::refundPence($booking));

            continue;
        }

        $this->travelTo($booking->starts_at->subMinutes(30));
        if ($rental = $booking->rental) {
            app(CarHandover::class)->handOver($rental, $this->staff, ['fuel_eighths' => 8, 'mileage' => $rental->car->mileage + 1, 'photos' => $photos], $booking->customer->name);
        }
        $this->travelTo($booking->starts_at);
        app(JobProgress::class)->start($booking, $owner($booking), ['job-photos/before.jpg']);
        $this->travelTo($booking->ends_at);
        app(JobProgress::class)->complete($booking, $owner($booking), ['job-photos/after.jpg'], 'Done');

        if ($rental = $booking->rental?->refresh()) {
            $this->travelTo($rental->ends_at);
            $damage = $damaged === 0 ? 30000 : 0; // The first car back has a scraped bumper, beyond the deposit.
            $damaged += $damage ? 1 : 0;
            app(CarHandover::class)->takeBack($rental, $this->staff, ['fuel_eighths' => 7, 'mileage' => $rental->car->mileage + 12, 'photos' => $photos, 'notes' => $damage ? 'Scraped bumper' : null], $damage);
        }

        $booking->refresh();
        if ($i % 5 === 0) {
            app(LeaveReview::class)($booking, $booking->customer, mt_rand(3, 5), 'Good job');
        }
        if ($i % 9 === 1) {
            $issue = app(ReportProblem::class)($booking, $booking->customer, 'Wheels were still dirty afterwards.');
            if ($i % 2 === 1) {
                app(ResolveIssue::class)($issue, $this->staff, 'Sorry. Here is part of your money back.', 1500);
            }
        }
    }

    // 6. Two days after the last job, everyone due is paid; open problems still hold their payouts.
    $this->travelTo(CarbonImmutable::parse(Booking::max('ends_at'))->addHours(49));
    (new PayDetailers)->handle(app(PayDetailer::class), $this->stripe);

    $open = Booking::with('payout')->whereHas('issues', fn ($q) => $q->where('status', 'open'))->get();
    foreach ($open as $b) {
        expect($b->payout)->toBeNull();
    }

    // ---- The rules that must always hold ----

    // Nobody ever double-booked a van or bay among the bookings that went ahead.
    $overlaps = DB::scalar(<<<'SQL'
        SELECT count(*) FROM bookings a JOIN bookings b ON a.station_id = b.station_id AND a.id < b.id
        WHERE a.confirmed_at IS NOT NULL AND b.confirmed_at IS NOT NULL
          AND a.status NOT IN ('cancelled_by_customer', 'cancelled_by_detailer', 'refunded')
          AND b.status NOT IN ('cancelled_by_customer', 'cancelled_by_detailer', 'refunded')
          AND tstzrange(a.starts_at, a.blocked_until) && tstzrange(b.starts_at, b.blocked_until)
        SQL);
    expect($overlaps)->toBe(0);

    // No courtesy car was out to two people at once.
    $carOverlaps = DB::scalar(<<<'SQL'
        SELECT count(*) FROM rentals a JOIN rentals b ON a.fleet_vehicle_id = b.fleet_vehicle_id AND a.id < b.id
        WHERE a.status <> 'cancelled' AND b.status <> 'cancelled'
          AND tstzrange(a.starts_at, a.blocked_until) && tstzrange(b.starts_at, b.blocked_until)
        SQL);
    expect($carOverlaps)->toBe(0);

    // Every status history is a legal path that ends where the booking is.
    foreach (Booking::with('events')->get() as $booking) {
        $previous = null;
        foreach ($booking->events as $event) {
            expect($event->from_status)->toBe($previous, "{$booking->reference} history");
            if ($previous) {
                expect($previous->canBecome($event->to_status))->toBeTrue("{$booking->reference}: {$previous->value} to {$event->to_status->value}");
            }
            $previous = $event->to_status;
        }
        expect($previous)->toBe($booking->status, "{$booking->reference} ends as {$booking->status->value}");
    }

    // Every penny: charges match payments, refunds match, payouts are the detailer's share of what was kept.
    foreach (Booking::with(['payment', 'payout'])->whereHas('payment', fn ($q) => $q->whereNotNull('stripe_charge_id'))->get() as $booking) {
        $payment = $booking->payment;
        expect(LedgerEntry::where('type', LedgerType::Charge)->where('stripe_id', $payment->stripe_charge_id)->value('amount_pence'))->toBe($payment->amount_pence)
            ->and((int) LedgerEntry::where('booking_id', $booking->id)->where('type', LedgerType::Refund)->sum('amount_pence'))->toBe($payment->refunded_pence);

        if ($booking->payout) {
            $kept = $payment->amount_pence - $payment->refunded_pence;
            expect($booking->payout->amount_pence)->toBe(intdiv($booking->detailer_share_pence * $kept, $payment->amount_pence), $booking->reference);
        }
        if ($booking->status === BookingStatus::CancelledByDetailer || $booking->status === BookingStatus::Refunded) {
            expect($payment->refunded_pence)->toBe($payment->amount_pence, "{$booking->reference} refunded in full");
        }
    }

    // The courtesy car never reaches the detailer: their share is from the detailing alone.
    foreach (Booking::whereHas('rental')->get() as $booking) {
        $detailing = $booking->items()->where('kind', '!=', 'courtesy_car')->sum('price_pence');
        expect($booking->detailer_share_pence + $booking->fee_pence)->toBe((int) $detailing);
    }

    // The nightly check finds Stripe and the ledger in agreement on every day of the week.
    for ($day = CarbonImmutable::parse('2027-03-01'); $day->lessThanOrEqualTo(now()); $day = $day->addDay()) {
        expect(app(Reconcile::class)($day))->toBe([], "Reconciliation for {$day->toDateString()}");
    }

    // Ratings shown in search are the average of the visible reviews.
    foreach ($market as $business) {
        $avg = Review::visible()->where('detailer_business_id', $business->id)->avg('rating');
        $shown = app(FindDetailers::class)($business->latitude, $business->longitude)->getCollection()->firstWhere('id', $business->id);
        expect($shown?->rating === null ? null : round((float) $shown->rating, 4))->toBe($avg === null ? null : round((float) $avg, 4));
    }

    // And every kind of thing actually happened, so the rules above were tested on real cases.
    $statuses = Booking::pluck('status')->map->value->countBy();
    if (getenv('MARKET_REPORT')) {
        fwrite(STDERR, json_encode(['outcomes' => $outcomes, 'statuses' => $statuses, 'payouts' => Payout::count(),
            'paid_out_pence' => (int) Payout::sum('amount_pence'), 'charged_pence' => (int) LedgerEntry::where('type', LedgerType::Charge)->sum('amount_pence'),
            'refunded_pence' => (int) LedgerEntry::where('type', LedgerType::Refund)->sum('amount_pence'), 'reviews' => Review::count(),
            'rentals' => Rental::pluck('status')->map->value->countBy()], JSON_PRETTY_PRINT).PHP_EOL);
    }
    expect($late->refresh()->status)->toBe(BookingStatus::PaidOut)
        ->and($late->payment->refunded_pence)->toBe(intdiv($late->total_pence, 2))
        ->and($outcomes['with_car'])->toBeGreaterThan(0)
        ->and($statuses['paid_out'] ?? 0)->toBeGreaterThan(10)
        ->and($statuses['expired'] ?? 0)->toBeGreaterThan(0)
        ->and($statuses['refunded'] ?? 0)->toBeGreaterThanOrEqual(1)
        ->and($statuses['completed'] ?? 0)->toBeGreaterThanOrEqual($open->count())
        ->and(Rental::where('status', RentalStatus::DamageClaim)->count())->toBe(1)
        ->and(Review::count())->toBeGreaterThan(3);
});
