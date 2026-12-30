<?php

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Bookings\Models\JobPhoto;
use App\Domain\Fleet\Enums\RentalStatus;
use App\Domain\Payments\Actions\StartPayment;
use App\Domain\Payments\Actions\SyncPaymentIntent;
use App\Filament\Resources\DriverChecks\Pages\ListDriverChecks;
use App\Filament\Resources\FleetVehicles\Pages\ManageFleetVehicles;
use App\Filament\Resources\Rentals\Pages\ListRentals;
use App\Filament\Resources\Rentals\RentalResource;
use App\Livewire\BookService;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    atLondonTime('2027-03-01 08:00');
    Notification::fake();
    config(['fleet.enabled' => true]);
});

it('offers a courtesy car at checkout and books it with the job', function () {
    fleetCar();
    $business = bookableBusiness(['service_mode' => ServiceMode::Unit, 'unit_address' => '1 Unit Road', 'coverage_miles' => null], ServiceMode::Unit);
    $customer = User::factory()->customer()->create();
    carFor($customer);
    approvedDriver($customer);
    $this->actingAs($customer);

    Livewire::test(BookService::class, ['business' => $business, 'service' => $business->services()->sole()])
        ->set('date', '2027-03-02')
        ->set('startsAt', '2027-03-02T10:00:00Z')
        ->assertSee('I need a car while mine is in')
        ->set('courtesyCar', true)
        ->assertSeeText('£85')
        ->call('hold')
        ->assertHasNoErrors();

    expect($customer->bookings()->sole()->rental->status)->toBe(RentalStatus::Reserved);
});

it('points customers without a driver check to the form', function () {
    fleetCar();
    $business = bookableBusiness(['service_mode' => ServiceMode::Unit, 'unit_address' => '1 Unit Road'], ServiceMode::Unit);
    $customer = User::factory()->customer()->create();
    carFor($customer);
    $this->actingAs($customer);

    Livewire::test(BookService::class, ['business' => $business, 'service' => $business->services()->sole()])
        ->set('date', '2027-03-02')
        ->set('startsAt', '2027-03-02T10:00:00Z')
        ->assertSee('You need a driver check first')
        ->set('courtesyCar', true)
        ->call('hold');

    expect($customer->bookings()->sole()->rental)->toBeNull();
});

it('hides courtesy cars when the fleet is switched off', function () {
    config(['fleet.enabled' => false]);
    $customer = User::factory()->customer()->create();

    $this->actingAs($customer)->get(route('driver-check'))->assertNotFound();
    actingAsStaff();
    expect(RentalResource::canAccess())->toBeFalse();
});

it('lets staff add cars, approve drivers and hand a car over', function () {
    $stripe = fakeStripe();
    actingAsStaff();

    Livewire::test(ManageFleetVehicles::class)
        ->callAction('create', ['registration' => 'ab12 xyz', 'make_model' => 'Kia Picanto', 'gearbox' => 'manual', 'fuel_type' => 'petrol', 'seats' => 4, 'mileage' => 5000,
            'mot_due' => '2027-12-01', 'insurance_due' => '2027-12-01', 'tax_due' => '2027-12-01', 'on_road' => true])
        ->assertHasNoActionErrors();

    $pending = approvedDriver(User::factory()->customer()->create(), ['status' => 'pending', 'approved_until' => null]);
    Livewire::test(ListDriverChecks::class)->callAction(TestAction::make('approve')->table($pending))->assertHasNoActionErrors();
    expect($pending->refresh()->status->value)->toBe('approved');

    $booking = bookingWithCar();
    app(SyncPaymentIntent::class)($stripe->succeed(app(StartPayment::class)($booking)->id));
    $rental = $booking->rental;
    $this->travelBack(); // Livewire refuses temporary uploads that look a day old.
    Storage::fake(JobPhoto::disk());

    Livewire::test(ListRentals::class)
        ->removeTableFilter('open')
        ->callAction(TestAction::make('handOver')->table($rental), [
            'photos' => [UploadedFile::fake()->create('front.jpg', 200, 'image/jpeg')],
            'fuel_eighths' => 8, 'mileage' => 12050, 'signed_name' => 'Ada Lovelace', 'agreed' => true,
        ])
        ->assertHasNoActionErrors();

    expect($rental->refresh()->status)->toBe(RentalStatus::CheckedOut)->and($rental->deposit_status)->toBe('held');
});
