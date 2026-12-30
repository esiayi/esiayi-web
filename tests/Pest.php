<?php

use App\Domain\Accounts\Enums\DocumentType;
use App\Domain\Accounts\Enums\MemberRole;
use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Accounts\Jobs\LocateBusinessPostcode;
use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Bookings\Actions\HoldSlot;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Catalogue\Models\ServiceCategory;
use App\Domain\Fleet\Models\DriverCheck;
use App\Domain\Fleet\Models\FleetVehicle;
use App\Domain\Payments\Actions\StartPayment;
use App\Domain\Payments\Actions\SyncPaymentIntent;
use App\Domain\Payments\Stripe\StripeGateway;
use App\Domain\Vehicles\Models\Vehicle;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Tests\Fakes\FakeStripe;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        Http::preventStrayRequests();
        // Postcode lookups call postcodes.io; tests run the job directly when they need it.
        Queue::fake([LocateBusinessPostcode::class]);
    })
    ->in('Feature');

/** Signs in as the owner of a new business and makes it the current team in the detailer portal. */
function actingAsDetailer(array $business = []): DetailerBusiness
{
    $owner = User::factory()->detailer()->create();
    $model = DetailerBusiness::factory()->ownedBy($owner)->create($business);

    test()->actingAs($owner);
    Filament::setCurrentPanel(Filament::getPanel('partner'));
    Filament::setTenant($model);
    // Requests boot the panel in middleware; Livewire tests have to do it here, or team scoping is skipped.
    Filament::bootCurrentPanel();

    return $model;
}

function actingAsStaff(): User
{
    $staff = User::factory()->staff()->create();

    test()->actingAs($staff);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::bootCurrentPanel();

    return $staff;
}

/**
 * A business customers can book: insured, approved, payouts on, based at Westminster (51.501, -0.1416) and travelling 10 miles.
 * One van, open every day 09:00 to 17:00 with 30 minutes' travel between jobs, and a Full valet priced for small and medium cars.
 */
function bookableBusiness(array $overrides = [], ServiceMode $serviceMode = ServiceMode::Mobile): DetailerBusiness
{
    $business = DetailerBusiness::factory()->approved()->create([
        'service_mode' => ServiceMode::Mobile,
        'coverage_miles' => 10,
        'latitude' => 51.501009,
        'longitude' => -0.141588,
        'payouts_enabled' => true,
        ...$overrides,
    ]);
    $business->documents()->create(['type' => DocumentType::PublicLiabilityInsurance, 'path' => 'x.pdf', 'original_name' => 'x.pdf', 'expires_at' => now()->addYear()]);

    $category = ServiceCategory::firstOrCreate(['slug' => 'full-valet'], ['name' => 'Full valet']);
    $service = $business->services()->create(['service_category_id' => $category->id, 'name' => 'Full valet', 'mode' => $serviceMode]);
    $service->prices()->createMany([
        ['size_class' => 'small', 'price_pence' => 6000, 'duration_min' => 120],
        ['size_class' => 'medium', 'price_pence' => 7000, 'duration_min' => 150],
    ]);
    $addOn = $business->addOns()->create(['name' => 'Pet hair', 'price_pence' => 1500, 'duration_min' => 30]);
    $service->addOns()->attach($addOn);

    if ($business->service_mode->coversMobile()) {
        addStation($business, 'van', 'Van 1', 30);
    }
    if ($business->service_mode->coversUnit()) {
        addStation($business, 'bay', 'Bay A', 0);
    }

    return $business->refresh();
}

function addStation(DetailerBusiness $business, string $kind, string $name, int $bufferMin = 0, string $opens = '09:00', string $closes = '17:00')
{
    $station = $business->stations()->create(['name' => $name, 'kind' => $kind, 'travel_buffer_min' => $bufferMin]);
    $station->openingHours()->create(['days' => [1, 2, 3, 4, 5, 6, 7], 'opens_at' => $opens, 'closes_at' => $closes]);

    return $station;
}

function carFor(User $customer, string $size = 'small', string $registration = 'AB12CDE'): Vehicle
{
    return $customer->vehicles()->create(['registration' => $registration, 'make' => 'FORD', 'colour' => 'SILVER', 'year' => 2019, 'size_class' => $size]);
}

/** Freezes time at a London wall-clock time. */
function atLondonTime(string $datetime): void
{
    test()->travelTo(CarbonImmutable::parse($datetime, 'Europe/London'));
}

function fakeStripe(): FakeStripe
{
    $fake = new FakeStripe;
    app()->instance(StripeGateway::class, $fake);

    return $fake;
}

/**
 * A booking held, paid and confirmed: £60 Full valet, small car, on a business with a connected Stripe account.
 *
 * @return array{0: Booking, 1: FakeStripe}
 */
function paidBooking(array $business = []): array
{
    $stripe = app(StripeGateway::class);
    $stripe = $stripe instanceof FakeStripe ? $stripe : fakeStripe();

    $business = bookableBusiness(['service_mode' => ServiceMode::Unit, 'unit_address' => '1 Unit Road', 'coverage_miles' => null, 'stripe_account_id' => 'acct_'.Str::random(10), ...$business], ServiceMode::Unit);
    $business->addMember(User::factory()->detailer()->create(), MemberRole::Owner);
    $customer = User::factory()->customer()->create();

    $booking = app(HoldSlot::class)($customer, $business->services()->sole(), carFor($customer), ServiceMode::Unit, CarbonImmutable::parse('2027-03-02 10:00', 'Europe/London'));
    $intent = app(StartPayment::class)($booking);
    app(SyncPaymentIntent::class)($stripe->succeed($intent->id));

    return [$booking->refresh(), $stripe];
}

function fleetCar(array $overrides = []): FleetVehicle
{
    static $n = 0;
    $n++;

    return FleetVehicle::create([
        'registration' => "FL{$n}CAR", 'make_model' => 'Toyota Yaris Hybrid', 'gearbox' => 'automatic', 'seats' => 5, 'fuel_type' => 'hybrid',
        'mileage' => 12000, 'mot_due' => now()->addYear(), 'insurance_due' => now()->addYear(), 'tax_due' => now()->addYear(),
        ...$overrides,
    ]);
}

function approvedDriver(User $user, array $overrides = []): DriverCheck
{
    return $user->driverChecks()->create([
        'full_name' => $user->name, 'date_of_birth' => now()->subYears(35), 'licence_number' => 'MORGA753116SM9IJ', 'check_code' => 'Ab12Cd34',
        'points_declared' => 0, 'licence_photo_path' => 'licences/x.jpg', 'status' => 'approved', 'approved_until' => now()->addYear(), ...$overrides,
    ]);
}

/** A held unit booking at 10:00 on 2 March 2027 with a courtesy car, for a customer with an approved driver check. */
function bookingWithCar(?User $customer = null): Booking
{
    $business = bookableBusiness(['service_mode' => ServiceMode::Unit, 'unit_address' => '1 Unit Road', 'coverage_miles' => null, 'stripe_account_id' => 'acct_'.Str::random(8)], ServiceMode::Unit);
    $customer ??= User::factory()->customer()->create();
    if (! $customer->driverChecks()->exists()) {
        approvedDriver($customer);
    }

    return app(HoldSlot::class)($customer, $business->services()->sole(), carFor($customer, registration: 'CU'.Str::random(5)),
        ServiceMode::Unit, CarbonImmutable::parse('2027-03-02 10:00', 'Europe/London'), courtesyCar: true);
}
