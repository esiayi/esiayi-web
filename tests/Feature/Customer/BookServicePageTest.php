<?php

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Accounts\Enums\UserRole;
use App\Domain\Bookings\Actions\HoldSlot;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Vehicles\Models\Vehicle;
use App\Livewire\BookService;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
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

function guestPicksEverything(): Testable
{
    auth()->logout();

    return Livewire::test(BookService::class, ['business' => test()->business, 'service' => test()->service])
        ->assertSet('addingVehicle', true)
        ->set('vehicleForm.registration', 'gu35 tcr')
        ->set('vehicleForm.sizeClass', 'medium')
        ->call('saveVehicle')
        ->assertHasNoErrors()
        ->set('addressLine1', '10 Test Street')
        ->set('postcode', 'SW1A 2AA')
        ->set('date', '2027-03-02')
        ->set('startsAt', '2027-03-02T10:00:00Z');
}

it('lets a guest choose everything before asking for an account', function () {
    auth()->logout();
    $this->get(route('book', [$this->business, $this->service]))->assertOk()->assertSee("Next you'll create an account or sign in", false);

    guestPicksEverything()
        ->assertSee('£70')
        ->call('hold')
        ->assertHasNoErrors()
        ->assertSet('needsAccount', true)
        ->assertSee('Almost there');

    expect(Booking::count())->toBe(0)->and(Vehicle::where('registration', 'GU35TCR')->exists())->toBeFalse();
});

it('creates the account at checkout and holds the time the guest picked', function () {
    Notification::fake();

    guestPicksEverything()
        ->call('hold')
        ->set('account.name', 'Grace Hopper')
        ->set('account.email', 'grace@example.com')
        ->set('account.password', 'a-long-password')
        ->set('account.terms', true)
        ->call('createAccountAndHold')
        ->assertHasNoErrors();

    $user = User::firstWhere('email', 'grace@example.com');
    expect($user)->not->toBeNull()
        ->and($user->role)->toBe(UserRole::Customer)
        ->and($user->terms_accepted_at)->not->toBeNull()
        ->and(auth()->id())->toBe($user->id)
        ->and($user->vehicles()->sole()->registration)->toBe('GU35TCR')
        ->and($user->bookings()->sole()->status)->toBe(BookingStatus::PendingPayment);
    Notification::assertSentTo($user, VerifyEmail::class);
});

it('needs the terms ticked before creating the account', function () {
    guestPicksEverything()
        ->call('hold')
        ->set('account.name', 'Grace Hopper')
        ->set('account.email', 'grace@example.com')
        ->set('account.password', 'a-long-password')
        ->call('createAccountAndHold')
        ->assertHasErrors(['account.terms']);

    expect(User::where('email', 'grace@example.com')->exists())->toBeFalse()->and(Booking::count())->toBe(0);
});

it('signs an existing customer in at checkout and uses the car they already saved', function () {
    $this->customer->update(['password' => 'their-password']);
    $saved = carFor($this->customer, 'medium', 'GU35TCR');

    guestPicksEverything()
        ->call('hold')
        ->set('accountMode', 'existing')
        ->set('account.email', $this->customer->email)
        ->set('account.password', 'their-password')
        ->call('signInAndHold')
        ->assertHasNoErrors()
        ->assertRedirect(route('bookings.show', $this->customer->bookings()->sole()));

    expect($this->customer->vehicles()->where('registration', 'GU35TCR')->count())->toBe(1)
        ->and($this->customer->bookings()->sole()->customer_vehicle_id)->toBe($saved->id);
});

it("doesn't hold anything when the password is wrong", function () {
    guestPicksEverything()
        ->call('hold')
        ->set('accountMode', 'existing')
        ->set('account.email', $this->customer->email)
        ->set('account.password', 'not-it')
        ->call('signInAndHold')
        ->assertHasErrors(['account.email']);

    expect(auth()->check())->toBeFalse()->and(Booking::count())->toBe(0);
});

it("won't let the page change a guest's car behind the server's back", function () {
    guestPicksEverything()->set('guestVehicle', ['registration' => 'X', 'size_class' => 'small']);
})->throws(CannotUpdateLockedPropertyException::class);

it("does not show another business's service under this business", function () {
    $other = bookableBusiness();

    $this->get("/book/{$this->business->slug}/{$other->services()->sole()->id}")->assertNotFound();
});
