<?php

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Accounts\Enums\UserRole;
use App\Domain\Bookings\Actions\HoldSlot;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Livewire\ManageVehicles;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    atLondonTime('2027-03-01 08:00');
    Http::fake(['api.postcodes.io/postcodes/SW*' => Http::response(['status' => 200, 'result' => ['latitude' => 51.4965, 'longitude' => -0.1447]])]);
});

function customerBooking(): array
{
    $business = bookableBusiness(['name' => 'Bright Detailing']);
    $customer = User::factory()->customer()->create();
    $booking = app(HoldSlot::class)($customer, $business->services()->sole(), carFor($customer), ServiceMode::Mobile,
        CarbonImmutable::parse('2027-03-02 10:00', 'Europe/London'), address: ['address_line_1' => '10 Test Street', 'postcode' => 'SW1A 2AA']);

    return [$customer, $booking];
}

it('finds detailers by postcode', function () {
    bookableBusiness(['name' => 'Bright Detailing']);

    $this->get('/detailers?postcode=sw1v1aa')
        ->assertOk()
        ->assertSeeText('1 detailer near SW1V 1AA')
        ->assertSeeText('Bright Detailing')
        ->assertSeeText('from £60');
});

it('explains a postcode it cannot find', function () {
    Http::fake(['api.postcodes.io/postcodes/ZZ*' => Http::response(['status' => 404], 404)]);

    $this->get('/detailers?postcode=ZZ1 1ZZ')->assertOk()->assertSee("We couldn't find ZZ1 1ZZ");
});

it('hides detailers who are not bookable', function () {
    $business = bookableBusiness(['payouts_enabled' => false]);

    $this->get(route('detailers.show', $business))->assertNotFound();
});

it('shows a detailer with prices for each car size', function () {
    $business = bookableBusiness(['name' => 'Bright Detailing']);

    $this->get(route('detailers.show', $business))
        ->assertOk()
        ->assertSee('Full valet')
        ->assertSee('£70')
        ->assertSee('2 h 30 min');
});

it('shows customers only their own bookings', function () {
    [$customer, $booking] = customerBooking();

    $this->actingAs($customer)->get(route('bookings.show', $booking))->assertOk()->assertSee($booking->reference)->assertSee('£60');
    $this->actingAs(User::factory()->customer()->create())->get(route('bookings.show', $booking))->assertNotFound();
});

it('lets a customer let a held time go', function () {
    [$customer, $booking] = customerBooking();

    $this->actingAs($customer)->post(route('bookings.release', $booking))->assertRedirect();

    expect($booking->refresh()->status)->toBe(BookingStatus::CancelledByCustomer);
});

it('lists upcoming bookings', function () {
    [$customer, $booking] = customerBooking();

    $this->actingAs($customer)->get(route('bookings.index'))->assertOk()->assertSeeText('Tue, 10:00')->assertSeeText('Bright Detailing');
});

it('signs new people up as customers and asks them to confirm their email', function () {
    $this->post('/register', ['name' => 'Ada', 'email' => 'ada@example.com', 'password' => 'a-long-password', 'password_confirmation' => 'a-long-password', 'terms' => '1'])
        ->assertRedirect('/');

    $user = User::firstWhere('email', 'ada@example.com');
    expect($user->role)->toBe(UserRole::Customer)->and($user->hasVerifiedEmail())->toBeFalse()->and($user->terms_accepted_at)->not->toBeNull();
    $this->get('/account/cars')->assertOk()->assertSee('Confirm your email');
    $this->get('/account/driver-check')->assertRedirect(route('verification.notice'));
});

it("won't sign anyone up who hasn't agreed to the terms", function () {
    $this->post('/register', ['name' => 'Ada', 'email' => 'ada@example.com', 'password' => 'a-long-password', 'password_confirmation' => 'a-long-password'])
        ->assertSessionHasErrors('terms');

    expect(User::where('email', 'ada@example.com')->exists())->toBeFalse();
});

it('lets a customer add and remove cars', function () {
    $customer = User::factory()->customer()->create();
    $this->actingAs($customer);

    Livewire::test(ManageVehicles::class)
        ->set('adding', true)
        ->set('vehicleForm.registration', 'AB12 CDE')
        ->set('vehicleForm.make', 'Ford')
        ->set('vehicleForm.sizeClass', 'small')
        ->call('save')
        ->assertHasNoErrors()
        ->assertSee('AB12CDE')
        ->set('vehicleForm.registration', 'ab12cde')
        ->set('vehicleForm.sizeClass', 'small')
        ->call('save')
        ->assertHasErrors(['vehicleForm.registration' => 'unique']);

    Livewire::test(ManageVehicles::class)->call('remove', $customer->vehicles()->sole()->id);
    expect($customer->vehicles()->count())->toBe(0);
});

it('lets people see the password they are typing', function () {
    $this->get(route('register'))->assertSee('Show password')->assertSee("x-bind:type=\"show ? 'text' : 'password'\"", false);
    $this->get(route('login'))->assertSee('Show password');
});
