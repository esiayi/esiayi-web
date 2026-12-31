<?php

use App\Domain\Bookings\Notifications\BookingCancelled;
use App\Domain\Bookings\Notifications\BookingConfirmed;
use App\Domain\Bookings\Notifications\BookingReminder;
use App\Domain\Bookings\Notifications\DetailerOnTheWay;
use App\Domain\Bookings\Notifications\JobCompleted;
use App\Domain\Bookings\Notifications\NewBooking;
use App\Filament\Auth\EditProfile;
use App\Livewire\BookService;
use App\Models\User;
use App\Support\Sms\PhoneNumber;
use App\Support\Sms\SmsSender;
use App\Support\Sms\TwilioSmsSender;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Tests\Fakes\FakeSms;

beforeEach(function () {
    atLondonTime('2027-03-01 08:00');
});

it('only texts UK mobile numbers, in the form providers expect', function () {
    expect(PhoneNumber::ukMobile('07700 900123'))->toBe('+447700900123')
        ->and(PhoneNumber::ukMobile('+44 (0)7700-900123'))->toBe('+447700900123')
        ->and(PhoneNumber::ukMobile('+44 7700 900123'))->toBe('+447700900123')
        ->and(PhoneNumber::ukMobile('447700900123'))->toBe('+447700900123')
        ->and(PhoneNumber::ukMobile('020 7946 0000'))->toBeNull()
        ->and(PhoneNumber::ukMobile(''))->toBeNull()
        ->and(PhoneNumber::mask('+447700900123'))->toBe('+447700***123');
});

it('sends booking texts to the customer and the detailer', function () {
    Notification::fake();
    [$booking] = paidBooking();

    Notification::assertSentTo($booking->customer, BookingConfirmed::class, fn ($n, array $channels) => in_array('sms', $channels, true));
    Notification::assertSentTo($booking->business->owners, NewBooking::class, fn ($n, array $channels) => in_array('sms', $channels, true));
});

it('texts the customer at the moments that matter, in one message each', function () {
    [$booking] = paidBooking();
    $sms = new FakeSms;
    app()->instance(SmsSender::class, $sms);
    $booking->customer->update(['phone' => '07700 900123']);
    $customer = $booking->customer->refresh();

    $customer->notifyNow(new BookingConfirmed($booking));
    $customer->notifyNow(new DetailerOnTheWay($booking));
    $customer->notifyNow(new JobCompleted($booking));
    $customer->notifyNow(new BookingReminder($booking, forDetailer: false, soon: true));
    $customer->notifyNow(new BookingReminder($booking, forDetailer: false, soon: false));
    $customer->notifyNow(new BookingCancelled($booking, refundedPence: 0, byCustomer: true));

    $texts = $sms->textsTo('+447700900123');
    expect($texts)->toHaveCount(4)
        ->and($texts[0])->toContain($booking->business->name)->toContain(route('bookings.show', $booking))
        ->and($texts[1])->toContain('on the way')->toContain($booking->vehicle_registration)
        ->and($texts[2])->toContain('report any problem')
        ->and($texts[3])->toContain('at 10:00');

    foreach ($texts as $text) {
        expect(mb_strlen($text))->toBeLessThanOrEqual(160);
    }
});

it('skips people without a mobile number', function () {
    [$booking] = paidBooking();
    $sms = new FakeSms;
    app()->instance(SmsSender::class, $sms);
    $booking->customer->update(['phone' => null]);

    $booking->customer->refresh()->notifyNow(new DetailerOnTheWay($booking));

    expect($sms->sent)->toBe([]);
});

it('sends through Twilio when it is set up', function () {
    Http::fake(['api.twilio.com/*' => Http::response(['sid' => 'SM123'], 201)]);

    (new TwilioSmsSender('AC123', 'secret', 'ESIAYI'))->send('+447700900123', 'Hello');

    Http::assertSent(fn (Request $request) => $request->url() === 'https://api.twilio.com/2010-04-01/Accounts/AC123/Messages.json'
        && $request['To'] === '+447700900123'
        && $request['From'] === 'ESIAYI'
        && $request['Body'] === 'Hello'
        && $request->hasHeader('Authorization', 'Basic '.base64_encode('AC123:secret')));
});

it('asks for a mobile at checkout and keeps it for texts', function () {
    Http::fake(['api.postcodes.io/*' => Http::response(['status' => 200, 'result' => ['latitude' => 51.501, 'longitude' => -0.1416]])]);
    $business = bookableBusiness();
    $customer = User::factory()->customer()->create(['phone' => null]);
    $this->actingAs($customer);

    $checkout = Livewire::test(BookService::class, ['business' => $business, 'service' => $business->services()->sole()])
        ->set('vehicleForm.registration', 'MB12ILE')
        ->set('vehicleForm.sizeClass', 'medium')
        ->call('saveVehicle')
        ->set('addressLine1', '10 Test Street')
        ->set('postcode', 'SW1A 2AA')
        ->set('date', '2027-03-02')
        ->set('startsAt', '2027-03-02T10:00:00Z')
        ->set('phone', '020 7946 0000')
        ->call('hold')
        ->assertHasErrors(['phone']);

    $checkout->set('phone', '07700 900123')->call('hold')->assertHasNoErrors();

    expect($customer->refresh()->phone)->toBe('07700 900123')
        ->and($customer->routeNotificationForSms())->toBe('07700 900123');
});

it('lets detailers and staff keep a mobile on their profile', function () {
    $business = actingAsDetailer();
    $user = auth()->user();

    Livewire::test(EditProfile::class)
        ->fillForm(['phone' => '7700 900'])
        ->call('save')
        ->assertHasFormErrors(['phone']);

    Livewire::test(EditProfile::class)
        ->fillForm(['phone' => '07700 900456'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($user->refresh()->phone)->toBe('07700 900456');
});
