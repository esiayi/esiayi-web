<?php

use App\Domain\Vehicles\Models\Vehicle;
use App\Domain\Vehicles\Support\Dvla;
use Illuminate\Support\Facades\Http;

it('looks a car up by registration', function () {
    config(['services.dvla.key' => 'test-key']);
    Http::fake(['driver-vehicle-licensing.api.gov.uk/*' => Http::response(['make' => 'FORD', 'colour' => 'SILVER', 'yearOfManufacture' => 2019])]);

    expect(Dvla::lookup('ab12 cde'))->toBe(['make' => 'FORD', 'colour' => 'SILVER', 'year' => 2019]);
    Http::assertSent(fn ($request) => $request['registrationNumber'] === 'AB12CDE' && $request->header('x-api-key') === ['test-key']);
});

it('lets the customer type the details when DVLA has no answer', function () {
    config(['services.dvla.key' => 'test-key']);
    Http::fake(['driver-vehicle-licensing.api.gov.uk/*' => Http::response(['errors' => []], 404)]);

    expect(Dvla::lookup('ZZ99ZZZ'))->toBeNull();
});

it('does nothing without a key', function () {
    config(['services.dvla.key' => null]);

    expect(Dvla::lookup('AB12CDE'))->toBeNull();
    Http::assertNothingSent();
});

it('describes a car in plain words', function () {
    expect((new Vehicle(['make' => 'LAND ROVER', 'colour' => 'BLACK', 'year' => 2021]))->description())->toBe('Black Land Rover, 2021')
        ->and(Vehicle::normaliseRegistration(' ab12-cde '))->toBe('AB12CDE');
});
