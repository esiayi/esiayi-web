<?php

use App\Domain\Bookings\Actions\JobProgress;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Jobs\SendRebookReminders;
use App\Domain\Bookings\Notifications\TimeToRebook;
use App\Livewire\BookService;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Livewire\Livewire;

beforeEach(function () {
    atLondonTime('2027-03-01 08:00');
    Notification::fake();
    [$this->booking] = paidBooking();
    $this->booking->items()->create(['kind' => 'add_on', 'name' => 'Pet hair', 'price_pence' => 1500, 'duration_min' => 30, 'add_on_id' => $this->booking->business->addOns()->sole()->id]);
    $owner = $this->booking->business->owners()->first();
    atLondonTime('2027-03-02 09:55');
    app(JobProgress::class)->start($this->booking, $owner, ['job-photos/b.jpg']);
    app(JobProgress::class)->complete($this->booking, $owner, ['job-photos/a.jpg']);
});

it('offers to book the same job again from a finished booking', function () {
    $this->actingAs($this->booking->customer)->get(route('bookings.show', $this->booking))
        ->assertSee('Book '.$this->booking->business->name.' again')
        ->assertSee($this->booking->rebookUrl(), false);
    $this->get(route('bookings.index'))->assertSee('Book again');
});

it('fills in the car, place and extras from the earlier booking', function () {
    $this->actingAs($this->booking->customer);

    Livewire::withQueryParams(['again' => $this->booking->reference])
        ->test(BookService::class, ['business' => $this->booking->business, 'service' => $this->booking->service])
        ->assertSet('vehicleId', $this->booking->customer_vehicle_id)
        ->assertSet('mode', 'unit')
        ->assertSet('addOnIds', [$this->booking->business->addOns()->sole()->id]);
});

it("ignores a booking reference that isn't the customer's", function () {
    $this->actingAs(User::factory()->customer()->create());

    Livewire::withQueryParams(['again' => $this->booking->reference])
        ->test(BookService::class, ['business' => $this->booking->business, 'service' => $this->booking->service])
        ->assertSet('addOnIds', []);
});

it('reminds the customer once, ten weeks on, unless they have booked again', function () {
    $this->travel(config('bookings.rebook_reminder_days'))->days();

    (new SendRebookReminders)->handle();
    (new SendRebookReminders)->handle();

    Notification::assertSentToTimes($this->booking->customer, TimeToRebook::class, 1);
    expect($this->booking->refresh()->rebook_reminded_at)->not->toBeNull();
});

it('does not remind someone who has already come back', function () {
    $this->travel(10)->days();
    $later = $this->booking->replicate(['reference', 'rebook_reminded_at']);
    $later->fill(['status' => BookingStatus::Confirmed, 'starts_at' => now()->addDays(20), 'ends_at' => now()->addDays(20)->addHours(2), 'blocked_until' => now()->addDays(20)->addHours(2)])->save();
    $this->travel(config('bookings.rebook_reminder_days'))->days();

    (new SendRebookReminders)->handle();

    Notification::assertNotSentTo($this->booking->customer, TimeToRebook::class);
});

it('lets the customer turn reminders off from the email', function () {
    $this->get(URL::signedRoute('reminders.off', $this->booking->customer))->assertRedirect(route('home'));
    $this->travel(config('bookings.rebook_reminder_days'))->days();

    (new SendRebookReminders)->handle();

    expect($this->booking->customer->refresh()->reminders_opted_out_at)->not->toBeNull();
    Notification::assertNotSentTo($this->booking->customer, TimeToRebook::class);
});
