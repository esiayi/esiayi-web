<?php

use App\Domain\Bookings\Actions\JobProgress;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Models\JobPhoto;
use App\Domain\Bookings\Notifications\DetailerOnTheWay;
use App\Domain\Bookings\Notifications\JobCompleted;
use App\Filament\Partner\Resources\Bookings\Pages\ListBookings;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    atLondonTime('2027-03-01 08:00');
    Notification::fake();
    [$this->booking] = paidBooking();
    $this->owner = $this->booking->business->owners()->first();
});

function asOwnerInPortal($booking, $owner): void
{
    test()->actingAs($owner);
    Filament::setCurrentPanel(Filament::getPanel('partner'));
    Filament::setTenant($booking->business);
    Filament::bootCurrentPanel();
}

it('tells the customer a mobile detailer is on the way, once', function () {
    $this->booking->update(['mode' => 'mobile', 'address_line_1' => '10 Test Street', 'postcode' => 'SW1A 2AA']);

    app(JobProgress::class)->onTheWay($this->booking, $this->owner);

    expect($this->booking->refresh()->on_the_way_at)->not->toBeNull()
        ->and(fn () => app(JobProgress::class)->onTheWay($this->booking, $this->owner))->toThrow(DomainException::class);
    Notification::assertSentToTimes($this->booking->customer, DetailerOnTheWay::class, 1);
});

it('does not let a job start more than an hour early', function () {
    app(JobProgress::class)->start($this->booking, $this->owner, ['job-photos/x.jpg']);
})->throws(DomainException::class, 'from an hour before');

it('starts with before photos and finishes with after photos', function () {
    atLondonTime('2027-03-02 09:55');

    app(JobProgress::class)->start($this->booking, $this->owner, ['job-photos/b1.jpg', 'job-photos/b2.jpg']);
    app(JobProgress::class)->complete($this->booking, $this->owner, ['job-photos/a1.jpg'], 'Tar spots on the sills came off.');

    $booking = $this->booking->refresh();
    expect($booking->status)->toBe(BookingStatus::Completed)
        ->and($booking->started_at)->not->toBeNull()
        ->and($booking->completed_at)->not->toBeNull()
        ->and($booking->detailer_notes)->toBe('Tar spots on the sills came off.')
        ->and($booking->photos->countBy('stage')->all())->toBe(['before' => 2, 'after' => 1]);
    Notification::assertSentTo($booking->customer, JobCompleted::class);
});

it('needs photos to finish', function () {
    atLondonTime('2027-03-02 09:55');
    app(JobProgress::class)->start($this->booking, $this->owner, ['job-photos/b1.jpg']);

    app(JobProgress::class)->complete($this->booking, $this->owner, []);
})->throws(DomainException::class, 'at least one photo');

it('lets the detailer start and finish from the portal, uploading photos privately', function () {
    // Livewire rejects temporary uploads that look a day old, so this one runs at the real time.
    $this->travelBack();
    $start = now()->toImmutable()->addMinutes(30)->startOfMinute();
    $this->booking->update(['starts_at' => $start, 'ends_at' => $start->addHours(2), 'blocked_until' => $start->addHours(2)]);
    Storage::fake(JobPhoto::disk());
    asOwnerInPortal($this->booking, $this->owner);

    Livewire::test(ListBookings::class)
        ->callAction(TestAction::make('start')->table($this->booking), ['photos' => [UploadedFile::fake()->create('front.jpg', 300, 'image/jpeg')]])
        ->assertHasNoActionErrors();
    Livewire::test(ListBookings::class)
        ->callAction(TestAction::make('complete')->table($this->booking), ['photos' => [UploadedFile::fake()->create('after.jpg', 300, 'image/jpeg')], 'notes' => 'All done'])
        ->assertHasNoActionErrors();

    $booking = $this->booking->refresh();
    expect($booking->status)->toBe(BookingStatus::Completed)
        ->and($booking->photos)->toHaveCount(2)
        ->and($booking->photos->first()->path)->toStartWith("job-photos/{$booking->id}/");
    Storage::disk(JobPhoto::disk())->assertExists($booking->photos->first()->path);
});

it('shows the customer their photos', function () {
    Storage::fake(JobPhoto::disk());
    atLondonTime('2027-03-02 09:55');
    app(JobProgress::class)->start($this->booking, $this->owner, ['job-photos/b1.jpg']);
    app(JobProgress::class)->complete($this->booking, $this->owner, ['job-photos/a1.jpg'], 'Shiny');

    $this->actingAs($this->booking->customer)->get(route('bookings.show', $this->booking))
        ->assertOk()
        ->assertSee('After photo')
        ->assertSee('Shiny')
        ->assertSee('How did');
});

it('files a finished job under past bookings, in words customers use', function () {
    atLondonTime('2027-03-02 09:55');
    app(JobProgress::class)->start($this->booking, $this->owner, ['job-photos/b1.jpg']);
    app(JobProgress::class)->complete($this->booking, $this->owner, ['job-photos/a1.jpg']);
    $this->booking->moveTo(BookingStatus::PaidOut);

    $this->actingAs($this->booking->customer)->get(route('bookings.index'))
        ->assertSeeInOrder(['Past', 'Tue 2 Mar, 10:00', 'Completed'])
        ->assertDontSee('Coming up')
        ->assertDontSee('Paid out');
});
