<?php

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Bookings\Actions\HoldSlot;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Livewire\BookService;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    atLondonTime('2027-03-01 08:00');
    Http::fake(['api.postcodes.io/postcodes/SW1A*' => Http::response(['status' => 200, 'result' => ['latitude' => 51.501, 'longitude' => -0.1416]])]);
    $this->business = bookableBusiness();
    $this->service = $this->business->services()->sole();
    $this->customer = User::factory()->customer()->create();
    $this->car = carFor($this->customer);
    $this->actingAs($this->customer);
});

it('shows the times for the day the customer picks', function () {
    Livewire::test(BookService::class, ['business' => $this->business, 'service' => $this->service])
        ->assertSet('mode', 'mobile')
        ->assertSet('vehicleId', $this->car->id)
        ->set('date', '2027-03-02')
        ->assertSee('09:00')
        ->assertSee('15:00')
        ->assertDontSee('No times left that day');
});

it('holds the time and takes the customer to their booking', function () {
    Livewire::test(BookService::class, ['business' => $this->business, 'service' => $this->service])
        ->set('addOnIds', [$this->business->addOns()->sole()->id])
        ->set('addressLine1', '10 Test Street')
        ->set('postcode', 'SW1A 2AA')
        ->set('date', '2027-03-02')
        ->set('startsAt', '2027-03-02T10:00:00Z')
        ->call('hold')
        ->assertHasNoErrors()
        ->assertRedirect(route('bookings.show', $this->customer->bookings()->sole()));

    expect($this->customer->bookings()->sole())
        ->status->toBe(BookingStatus::PendingPayment)
        ->total_pence->toBe(7500);
});

it('says so when someone else took the time first', function () {
    $page = Livewire::test(BookService::class, ['business' => $this->business, 'service' => $this->service])
        ->set('addressLine1', '10 Test Street')
        ->set('postcode', 'SW1A 2AA')
        ->set('date', '2027-03-02')
        ->set('startsAt', '2027-03-02T10:00:00Z');

    $other = User::factory()->customer()->create();
    app(HoldSlot::class)($other, $this->service, carFor($other), ServiceMode::Mobile, CarbonImmutable::parse('2027-03-02T10:00:00Z'), address: ['address_line_1' => '1 Other Road', 'postcode' => 'SW1A 1AA']);

    $page->call('hold')
        ->assertHasErrors(['startsAt'])
        ->assertSet('startsAt', '')
        ->assertSee('Someone has just booked that time');
});

it('asks for the address on mobile jobs', function () {
    Livewire::test(BookService::class, ['business' => $this->business, 'service' => $this->service])
        ->set('postcode', '')
        ->set('startsAt', '2027-03-02T10:00:00Z')
        ->call('hold')
        ->assertHasErrors(['addressLine1' => 'required', 'postcode' => 'required']);
});

it('lets a customer add a car while booking', function () {
    $this->car->delete();

    Livewire::test(BookService::class, ['business' => $this->business, 'service' => $this->service])
        ->assertSet('addingVehicle', true)
        ->set('vehicleForm.registration', 'cd34 efg')
        ->set('vehicleForm.sizeClass', 'medium')
        ->call('saveVehicle')
        ->assertHasNoErrors()
        ->assertSet('addingVehicle', false)
        ->assertSee('£70');

    expect($this->customer->vehicles()->sole()->registration)->toBe('CD34EFG');
});

it('sends guests to sign in first', function () {
    auth()->logout();

    $this->get(route('book', [$this->business, $this->service]))->assertRedirect(route('login'));
});

it("does not show another business's service under this business", function () {
    $other = bookableBusiness();

    $this->get("/book/{$this->business->slug}/{$other->services()->sole()->id}")->assertNotFound();
});
