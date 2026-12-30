<?php

use App\Domain\Fleet\Actions\ReviewDriverCheck;
use App\Domain\Fleet\Enums\DriverCheckStatus;
use App\Domain\Fleet\Jobs\CheckFleetCompliance;
use App\Domain\Fleet\Models\DriverCheck;
use App\Domain\Fleet\Notifications\DriverCheckDecided;
use App\Domain\Payments\Notifications\StaffAlert;
use App\Livewire\DriverCheckForm;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Notification::fake();
    config(['fleet.enabled' => true]);
    $this->staff = User::factory()->staff()->create();
});

it('lets a customer send their licence for checking, kept private and encrypted', function () {
    Storage::fake(DriverCheck::disk());
    $customer = User::factory()->customer()->create();
    $this->actingAs($customer);

    Livewire::test(DriverCheckForm::class)
        ->set('fullName', 'Ada Lovelace')
        ->set('dateOfBirth', '1990-05-01')
        ->set('licenceNumber', 'lovel 905010 a99ab')
        ->set('checkCode', 'Ab12Cd34')
        ->set('points', 3)
        ->set('photo', UploadedFile::fake()->create('licence.jpg', 300, 'image/jpeg'))
        ->call('submit')
        ->assertHasNoErrors()
        ->assertSee('Being checked');

    $check = $customer->driverChecks()->sole();
    expect($check->status)->toBe(DriverCheckStatus::Pending)
        ->and($check->licence_number)->toBe('LOVEL905010A99AB')
        ->and(DB::table('driver_checks')->value('licence_number'))->not->toContain('LOVEL');
    Storage::disk(DriverCheck::disk())->assertExists($check->licence_photo_path);
    Notification::assertSentTo($this->staff, StaffAlert::class);
});

it('accepts a licence number copied with the issue number from section 5', function () {
    Storage::fake(DriverCheck::disk());
    $customer = User::factory()->customer()->create();
    $this->actingAs($customer);

    Livewire::test(DriverCheckForm::class)
        ->set('dateOfBirth', '1990-05-01')
        ->set('licenceNumber', 'MORGA753116SM9IJ 35')
        ->set('checkCode', 'Ab12Cd34')
        ->set('photo', UploadedFile::fake()->create('licence.jpg', 300, 'image/jpeg'))
        ->call('submit')
        ->assertHasNoErrors();

    expect($customer->driverChecks()->sole()->licence_number)->toBe('MORGA753116SM9IJ');
});

it('says what is wrong when the details are rejected', function () {
    $this->actingAs(User::factory()->customer()->create());

    Livewire::test(DriverCheckForm::class)
        ->set('licenceNumber', 'not a licence')
        ->call('submit')
        ->assertHasErrors(['licenceNumber', 'dateOfBirth', 'checkCode', 'photo'])
        ->assertSee("Some details need fixing. They're marked in red above.", false)
        ->assertSeeText("That doesn't look like a UK licence number.");
});

it('approves a driver for a year and tells them', function () {
    $customer = User::factory()->customer()->create();
    $check = approvedDriver($customer, ['status' => 'pending', 'approved_until' => null]);

    app(ReviewDriverCheck::class)->approve($check, $this->staff);

    expect($check->refresh()->status)->toBe(DriverCheckStatus::Approved)
        ->and($check->approved_until->toDateString())->toBe(today()->addYear()->toDateString());
    Notification::assertSentTo($customer, DriverCheckDecided::class);
});

it('will not approve a driver the insurance does not cover', function () {
    $check = approvedDriver(User::factory()->customer()->create(), ['status' => 'pending', 'approved_until' => null, 'date_of_birth' => now()->subYears(22)]);

    app(ReviewDriverCheck::class)->approve($check, $this->staff);
})->throws(DomainException::class, 'under 25');

it('tells the customer why a check was refused', function () {
    $customer = User::factory()->customer()->create();
    $check = approvedDriver($customer, ['status' => 'pending', 'approved_until' => null]);

    app(ReviewDriverCheck::class)->reject($check, $this->staff, 'The check code had expired. Get a new one and send it again.');

    expect($check->refresh()->status)->toBe(DriverCheckStatus::Rejected);
    Notification::assertSentTo($customer, DriverCheckDecided::class, fn ($n) => str_contains($n->toMail($customer)->render(), 'check code had expired'));
});

it('warns staff two weeks before an MOT, once a week', function () {
    $car = fleetCar(['mot_due' => today()->addDays(10)]);

    (new CheckFleetCompliance)->handle();
    (new CheckFleetCompliance)->handle();
    $this->travel(8)->days();
    (new CheckFleetCompliance)->handle();

    Notification::assertSentToTimes($this->staff, StaffAlert::class, 2);
    expect($car->refresh()->on_road)->toBeTrue();
});

it('takes a car off the road when its tax runs out and lists the bookings to swap', function () {
    atLondonTime('2027-03-01 08:00');
    $car = fleetCar(['tax_due' => '2027-03-05']);
    $booking = bookingWithCar();
    atLondonTime('2027-03-06 07:00');

    (new CheckFleetCompliance)->handle();

    expect($car->refresh()->on_road)->toBeFalse();
    Notification::assertSentTo($this->staff, StaffAlert::class, fn ($n) => str_contains($n->subject, 'off the road') && str_contains(implode(' ', $n->lines), $booking->reference));
});
