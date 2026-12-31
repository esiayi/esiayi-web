<?php

use App\Domain\Bookings\Actions\JobProgress;
use App\Domain\Bookings\Actions\SendBookingMessage;
use App\Domain\Bookings\Models\BookingMessage;
use App\Domain\Bookings\Notifications\NewBookingMessage;
use App\Livewire\BookingChat;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    atLondonTime('2027-03-01 08:00');
    Notification::fake();
    [$this->booking] = paidBooking();
    $this->owner = $this->booking->business->owners()->first();
});

it('lets the customer message the detailer from their booking, and emails the detailer once', function () {
    $this->actingAs($this->booking->customer);

    Livewire::test(BookingChat::class, ['booking' => $this->booking, 'as' => 'customer'])
        ->set('body', 'The gate code is 4321')
        ->call('send')
        ->assertHasNoErrors()
        ->set('body', 'Park on the left')
        ->call('send')
        ->assertSee('The gate code is 4321')
        ->assertSee('Park on the left');

    expect($this->booking->messages()->count())->toBe(2);
    Notification::assertSentToTimes($this->owner, NewBookingMessage::class, 1);
});

it('lets the detailer reply and marks messages read', function () {
    app(SendBookingMessage::class)($this->booking, $this->booking->customer, BookingMessage::CUSTOMER, 'Is 10:00 still fine?');
    $this->actingAs($this->owner);

    Livewire::test(BookingChat::class, ['booking' => $this->booking, 'as' => 'detailer'])
        ->assertSee('Is 10:00 still fine?')
        ->set('body', 'Yes, see you then')
        ->call('send');

    expect($this->booking->messages()->where('sender_role', 'customer')->first()->read_at)->not->toBeNull();
    Notification::assertSentTo($this->booking->customer, NewBookingMessage::class);
});

it('keeps other people out of the thread', function () {
    $this->actingAs(User::factory()->customer()->create());

    Livewire::test(BookingChat::class, ['booking' => $this->booking, 'as' => 'customer'])->assertForbidden();
});

it('closes the thread once the problem window is over', function () {
    atLondonTime('2027-03-02 09:55');
    app(JobProgress::class)->start($this->booking, $this->owner, ['job-photos/b.jpg']);
    app(JobProgress::class)->complete($this->booking, $this->owner, ['job-photos/a.jpg']);
    $this->travel(49)->hours();

    expect(fn () => app(SendBookingMessage::class)($this->booking->refresh(), $this->booking->customer, BookingMessage::CUSTOMER, 'Hello'))
        ->toThrow(DomainException::class, 'closed');
});

it('gives the detailer a private calendar feed of their jobs', function () {
    $url = $this->booking->business->calendarFeedUrl();

    $this->get($url)
        ->assertOk()
        ->assertHeader('Content-Type', 'text/calendar; charset=utf-8')
        ->assertSee('BEGIN:VCALENDAR', false)
        ->assertSee("UID:{$this->booking->reference}@esiayi", false)
        ->assertSee($this->booking->vehicle_registration);

    $this->get(route('calendar.business', 'not-the-token'))->assertNotFound();
});
