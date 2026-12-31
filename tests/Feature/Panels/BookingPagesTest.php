<?php

use App\Domain\Bookings\Actions\JobProgress;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Filament\Partner\Resources\Bookings\Pages\ListBookings;
use App\Filament\Partner\Resources\Bookings\Pages\ViewBooking;
use App\Filament\Partner\Resources\Services\Pages\CreateService;
use App\Filament\Resources\Bookings\Pages\ViewBooking as StaffViewBooking;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    atLondonTime('2027-03-01 08:00');
    Notification::fake();
    Storage::fake(config('filesystems.photos_disk'));
    [$this->booking] = paidBooking();
    $this->owner = $this->booking->business->owners()->first();
});

function inPartnerPortal($booking, $owner): void
{
    test()->actingAs($owner);
    Filament::setCurrentPanel(Filament::getPanel('partner'));
    Filament::setTenant($booking->business);
    Filament::bootCurrentPanel();
}

it('shows a detailer the whole story of a finished job', function () {
    atLondonTime('2027-03-02 09:55');
    app(JobProgress::class)->start($this->booking, $this->owner, ['job-photos/b1.jpg']);
    app(JobProgress::class)->complete($this->booking, $this->owner, ['job-photos/a1.jpg'], 'Tar spots came off.');
    inPartnerPortal($this->booking, $this->owner);

    Livewire::test(ViewBooking::class, ['record' => $this->booking->reference])
        ->assertOk()
        ->assertSeeInOrder(['Booked', 'Started', 'Done', 'Paid out'])
        ->assertSee('Before and after')
        ->assertSee('Your note to the customer')
        ->assertSee('Tar spots came off.')
        ->assertSee('Your share')
        ->assertSee('due')
        ->assertSee('Timeline')
        ->assertActionHidden('start')
        ->assertActionHidden('complete');
});

it('lets the detailer start the job from the booking page', function () {
    inPartnerPortal($this->booking, $this->owner);

    Livewire::test(ViewBooking::class, ['record' => $this->booking->reference])
        ->assertActionVisible('start')
        ->assertActionHidden('complete')
        ->assertActionVisible('cancel');
});

it("keeps one detailer out of another detailer's booking page", function () {
    [$other] = paidBooking();
    inPartnerPortal($this->booking, $this->owner);

    $this->get("/partner/{$this->booking->business->slug}/bookings/{$other->reference}")->assertNotFound();
});

it('leaves cancelled jobs out of coming up', function () {
    [$cancelled] = paidBooking();
    $cancelled->moveTo(BookingStatus::CancelledByCustomer);
    inPartnerPortal($cancelled, $cancelled->business->owners()->first());

    Livewire::test(ListBookings::class)->assertCanNotSeeTableRecords([$cancelled]);
});

it('shows staff the money and links the Stripe payment', function () {
    actingAsStaff();

    Livewire::test(StaffViewBooking::class, ['record' => $this->booking->reference])
        ->assertOk()
        ->assertSee("Detailer's share")
        ->assertSee('In Stripe')
        ->assertSee($this->booking->payment->stripe_payment_intent_id)
        ->assertActionVisible('refund');
});

it('asks before a new service goes live', function () {
    actingAsDetailer();

    $page = Livewire::test(CreateService::class)->instance();
    $action = (fn (): Action => $this->getCreateFormAction())->call($page);

    expect($action->isConfirmationRequired())->toBeTrue()
        ->and($action->getModalHeading())->toBe('Add this service?');
});
