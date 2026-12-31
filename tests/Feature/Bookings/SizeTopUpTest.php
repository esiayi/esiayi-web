<?php

use App\Domain\Bookings\Actions\JobProgress;
use App\Domain\Bookings\Actions\RequestSizeTopUp;
use App\Domain\Bookings\Actions\WaiveSizeTopUp;
use App\Domain\Bookings\Enums\TopUpStatus;
use App\Domain\Bookings\Notifications\SizeDifferencePaid;
use App\Domain\Bookings\Notifications\SizeDifferenceToPay;
use App\Domain\Catalogue\Enums\SizeClass;
use App\Domain\Payments\Actions\PayDetailer;
use App\Domain\Payments\Actions\StartTopUpPayment;
use App\Domain\Payments\Actions\SyncPaymentIntent;
use App\Domain\Payments\Enums\LedgerType;
use App\Domain\Payments\Models\LedgerEntry;
use App\Filament\Partner\Resources\Bookings\Pages\ViewBooking;
use App\Livewire\BookService;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    atLondonTime('2027-03-01 08:00');
    Notification::fake();
    [$this->booking, $this->stripe] = paidBooking();
    $this->owner = $this->booking->business->owners()->first();
});

it('books a car the customer is not sure about as medium and flags it for the detailer', function () {
    Http::fake(['api.postcodes.io/*' => Http::response(['status' => 200, 'result' => ['latitude' => 51.501, 'longitude' => -0.1416]])]);
    $business = bookableBusiness();
    $customer = User::factory()->customer()->create();
    $this->actingAs($customer);

    Livewire::test(BookService::class, ['business' => $business, 'service' => $business->services()->sole()])
        ->set('vehicleForm.registration', 'NS12URE')
        ->set('vehicleForm.sizeClass', 'unsure')
        ->call('saveVehicle')
        ->assertHasNoErrors()
        ->assertSee('Medium (not sure)')
        ->set('addressLine1', '10 Test Street')
        ->set('postcode', 'SW1A 2AA')
        ->set('date', '2027-03-02')
        ->set('startsAt', '2027-03-02T10:00:00Z')
        ->call('hold')
        ->assertHasNoErrors();

    $car = $customer->vehicles()->sole();
    expect($car->size_class)->toBe(SizeClass::Medium)->and($car->size_unsure)->toBeTrue()
        ->and($customer->bookings()->sole()->size_unsure)->toBeTrue();
});

it('asks the customer to pay the difference, worked out from the detailer prices', function () {
    $topUp = app(RequestSizeTopUp::class)($this->booking, SizeClass::Medium, $this->owner);

    expect($topUp->status)->toBe(TopUpStatus::Pending)
        ->and($topUp->amount_pence)->toBe(7000 - 6000)
        ->and($topUp->fee_pence)->toBe(150)
        ->and($topUp->detailer_share_pence)->toBe(850);
    Notification::assertSentTo($this->booking->customer, SizeDifferenceToPay::class);
});

it('refuses a size that costs the same or less', function () {
    app(RequestSizeTopUp::class)($this->booking, SizeClass::Small, $this->owner);
})->throws(DomainException::class, 'nothing to pay');

it("won't start the job until the difference is paid or waived", function () {
    atLondonTime('2027-03-02 09:55');
    $topUp = app(RequestSizeTopUp::class)($this->booking, SizeClass::Medium, $this->owner);

    expect(fn () => app(JobProgress::class)->start($this->booking, $this->owner, ['job-photos/b.jpg']))
        ->toThrow(DomainException::class, "hasn't paid the size difference");

    app(WaiveSizeTopUp::class)($topUp);
    app(JobProgress::class)->start($this->booking->refresh(), $this->owner, ['job-photos/b.jpg']);

    expect($topUp->refresh()->status)->toBe(TopUpStatus::Waived)
        ->and($this->booking->refresh()->started_at)->not->toBeNull();
});

it('records the payment, tells the detailer, and lets the job start', function () {
    $topUp = app(RequestSizeTopUp::class)($this->booking, SizeClass::Medium, $this->owner);

    $intent = app(StartTopUpPayment::class)($topUp);
    expect($intent->amount)->toBe(1000)->and($intent->metadata['size_top_up_id'])->toBe($topUp->id);

    app(SyncPaymentIntent::class)($this->stripe->succeed($intent->id));
    app(SyncPaymentIntent::class)($this->stripe->retrievePaymentIntent($intent->id));

    $topUp->refresh();
    expect($topUp->status)->toBe(TopUpStatus::Paid)
        ->and($topUp->stripe_charge_id)->not->toBeNull()
        ->and($this->booking->refresh()->size_class)->toBe(SizeClass::Medium)
        ->and(LedgerEntry::where('type', LedgerType::Charge)->where('stripe_id', $topUp->stripe_charge_id)->count())->toBe(1);
    Notification::assertSentToTimes($this->owner, SizeDifferencePaid::class, 1);
});

it('pays the detailer their share of the difference as its own transfer', function () {
    $topUp = app(RequestSizeTopUp::class)($this->booking, SizeClass::Medium, $this->owner);
    app(SyncPaymentIntent::class)($this->stripe->succeed(app(StartTopUpPayment::class)($topUp)->id));

    atLondonTime('2027-03-02 09:55');
    app(JobProgress::class)->start($this->booking->refresh(), $this->owner, ['job-photos/b.jpg']);
    app(JobProgress::class)->complete($this->booking, $this->owner, ['job-photos/a.jpg']);
    $this->travel(49)->hours();
    app(PayDetailer::class)($this->booking->refresh());

    $transfers = collect($this->stripe->callsTo('createTransfer'));
    expect($transfers)->toHaveCount(2)
        ->and($transfers[0]['params']['amount'])->toBe($this->booking->detailer_share_pence)
        ->and($transfers[1]['params'])->toMatchArray(['amount' => 850, 'source_transaction' => $topUp->refresh()->stripe_charge_id])
        ->and($topUp->stripe_transfer_id)->not->toBeNull();
});

it('gives the detailer the size check before starting, and the choice to waive', function () {
    $this->actingAs($this->owner);
    Filament::setCurrentPanel(Filament::getPanel('partner'));
    Filament::setTenant($this->booking->business);
    Filament::bootCurrentPanel();

    Livewire::test(ViewBooking::class, ['record' => $this->booking->reference])
        ->assertActionVisible('biggerCar')
        ->assertActionHidden('waiveTopUp')
        ->callAction('biggerCar', ['size' => 'medium'])
        ->assertActionHidden('start')
        ->assertActionVisible('waiveTopUp')
        ->assertSee('Waiting for the customer');
});

it('shows the customer what to pay on their booking', function () {
    app(RequestSizeTopUp::class)($this->booking, SizeClass::Medium, $this->owner);

    $this->actingAs($this->booking->customer)->get(route('bookings.show', $this->booking))
        ->assertSee('Your car is medium, not small')
        ->assertSee('£10 more')
        ->assertSee('This pays for the bigger size only');
});
