<?php

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Catalogue\Models\ServiceCategory;
use App\Domain\Search\FindDetailers;

// Customer in Victoria, about 0.6 miles from the Westminster base the helper uses.
const CUSTOMER_LAT = 51.4965;
const CUSTOMER_LNG = -0.1447;

function found(?int $categoryId = null): array
{
    return app(FindDetailers::class)(CUSTOMER_LAT, CUSTOMER_LNG, $categoryId)->pluck('name')->all();
}

it('finds mobile detailers whose area covers the customer, closest first', function () {
    bookableBusiness(['name' => 'Far but covers', 'latitude' => 51.5550, 'longitude' => -0.1084, 'coverage_miles' => 10]); // Highbury, ~4.5 miles
    bookableBusiness(['name' => 'Near', 'coverage_miles' => 3]);
    bookableBusiness(['name' => 'Too far', 'latitude' => 51.5550, 'longitude' => -0.1084, 'coverage_miles' => 2]);

    expect(found())->toBe(['Near', 'Far but covers']);
});

it('finds units within driving distance', function () {
    bookableBusiness(['name' => 'Unit nearby', 'service_mode' => ServiceMode::Unit, 'unit_address' => '1 Unit Road', 'coverage_miles' => null], ServiceMode::Unit);
    bookableBusiness(['name' => 'Unit in Reading', 'service_mode' => ServiceMode::Unit, 'unit_address' => '1 Unit Road', 'latitude' => 51.4543, 'longitude' => -0.9781], ServiceMode::Unit);

    expect(found())->toBe(['Unit nearby']);
});

it('filters by type of service and shows the lowest price', function () {
    bookableBusiness(['name' => 'Valeter']);
    $polisher = bookableBusiness(['name' => 'Polisher']);
    $polish = ServiceCategory::create(['name' => 'Machine polish', 'slug' => 'machine-polish']);
    $polisher->services()->create(['service_category_id' => $polish->id, 'name' => 'One-stage polish', 'mode' => 'mobile'])
        ->prices()->create(['size_class' => 'small', 'price_pence' => 15000, 'duration_min' => 240]);

    $results = app(FindDetailers::class)(CUSTOMER_LAT, CUSTOMER_LNG, $polish->id);

    expect($results->pluck('name')->all())->toBe(['Polisher'])
        ->and($results->first()->from_pence)->toBe(15000)
        ->and($results->first()->distance_miles)->toBeLessThan(1);
});

it('leaves out detailers who are not ready', function () {
    bookableBusiness(['name' => 'No payouts', 'payouts_enabled' => false]);
    bookableBusiness(['name' => 'Ready']);

    expect(found())->toBe(['Ready']);
});

it('agrees with the readiness checklist about who is bookable', function () {
    $ready = bookableBusiness();
    $expired = bookableBusiness();
    $expired->documents()->update(['expires_at' => now()->subDay()]);
    $closed = bookableBusiness();
    $closed->stations()->update(['is_active' => false]);
    $noUnitAddress = bookableBusiness(['service_mode' => ServiceMode::Both]);
    $pending = DetailerBusiness::factory()->create();

    $all = DetailerBusiness::all();

    expect(DetailerBusiness::bookable()->pluck('id')->sort()->values()->all())
        ->toBe($all->filter->isBookable()->pluck('id')->sort()->values()->all())
        ->toBe([$ready->id]);
});
