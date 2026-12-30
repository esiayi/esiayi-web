<?php

use App\Domain\Accounts\Enums\DocumentType;
use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Catalogue\Models\ServiceCategory;

function fullySetUp(array $overrides = []): DetailerBusiness
{
    $business = DetailerBusiness::factory()->approved()->create([
        'service_mode' => ServiceMode::Mobile, 'coverage_miles' => 10, 'latitude' => 51.5, 'longitude' => -0.1, ...$overrides,
    ]);
    $business->documents()->create(['type' => DocumentType::PublicLiabilityInsurance, 'path' => 'x.pdf', 'original_name' => 'x.pdf', 'expires_at' => now()->addYear()]);
    $category = ServiceCategory::firstOrCreate(['slug' => 'wash'], ['name' => 'Wash']);
    $business->services()->create(['service_category_id' => $category->id, 'name' => 'Wash', 'mode' => 'mobile'])
        ->prices()->create(['size_class' => 'small', 'price_pence' => 2500, 'duration_min' => 60]);
    $business->stations()->create(['name' => 'Van 1', 'kind' => 'van'])
        ->openingHours()->create(['days' => [1, 2, 3, 4, 5], 'opens_at' => '09:00', 'closes_at' => '17:00']);

    return $business->refresh();
}

it('lists everything a brand new business still has to do', function () {
    $business = DetailerBusiness::factory()->create();

    expect(collect($business->readiness()->checks)->where('done', true))->toBeEmpty()
        ->and($business->isBookable())->toBeFalse();
});

it('is bookable only once payouts are connected too', function () {
    $business = fullySetUp();

    expect(collect($business->readiness()->checks)->where('done', false)->pluck('key')->all())->toBe(['payouts'])
        ->and($business->isBookable())->toBeFalse();

    $business->update(['payouts_enabled' => true]);

    expect($business->refresh()->isBookable())->toBeTrue();
});

it('does not count expired insurance', function () {
    $business = fullySetUp();
    $business->documents()->update(['expires_at' => now()->subDay()]);

    expect($business->refresh()->readiness()->done('insurance'))->toBeFalse();
});

it('needs a travel distance for mobile work and an address for a unit', function () {
    expect(fullySetUp(['service_mode' => ServiceMode::Unit, 'coverage_miles' => null, 'unit_address' => '1 Unit Road'])->readiness()->done('profile'))->toBeTrue()
        ->and(fullySetUp(['service_mode' => ServiceMode::Unit, 'unit_address' => null])->readiness()->done('profile'))->toBeFalse()
        ->and(fullySetUp(['coverage_miles' => null])->readiness()->done('profile'))->toBeFalse();
});
