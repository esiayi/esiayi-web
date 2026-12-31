<?php

use App\Domain\Accounts\Models\DetailerBusiness;
use App\Http\Controllers\AreaController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\CalendarController;
use App\Http\Controllers\DetailerController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\Webhooks\StripeWebhookController;
use App\Livewire\BookService;
use App\Livewire\DriverCheckForm;
use App\Livewire\ManageVehicles;
use App\Models\User;
use App\Models\WaitlistEntry;
use App\Support\Postcodes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::post('/stripe/webhook', StripeWebhookController::class)->name('stripe.webhook');
Route::prefix('legal')->name('legal.')->group(function () {
    Route::view('/terms', 'legal.terms')->name('terms');
    Route::view('/detailers', 'legal.detailer-terms')->name('detailers');
    Route::view('/privacy', 'legal.privacy')->name('privacy');
    Route::view('/cookies', 'legal.cookies')->name('cookies');
    Route::view('/courtesy-car', 'legal.hire-terms')->name('hire');
    Route::view('/guarantee', 'legal.guarantee')->name('guarantee');
});
Route::get('/car-valeting/{district}', [AreaController::class, 'show'])->where('district', '[A-Za-z]{1,2}[0-9][0-9A-Za-z]?')->name('areas.show');
Route::get('/sitemap.xml', [AreaController::class, 'sitemap'])->name('sitemap');
Route::get('/calendar/jobs/{token}.ics', [CalendarController::class, 'business'])->middleware('throttle:60,1')->name('calendar.business');
Route::get('/robots.txt', [AreaController::class, 'robots'])->name('robots');
Route::get('/detailers', SearchController::class)->middleware('throttle:60,1')->name('search');
Route::get('/detailers/{business:slug}', [DetailerController::class, 'show'])->name('detailers.show');
// A detailer's own booking link, for their van, Instagram or WhatsApp. Customers who come through it are their clients.
// Kept in the session, not a tracking cookie, so it needs no cookie consent.
Route::get('/d/{business:slug}', function (DetailerBusiness $business) {
    session([BookService::OWN_LINK_SESSION => $business->id]);

    return redirect()->route('detailers.show', $business);
})->name('detailers.own-link');
Route::post('/waitlist', function (Request $request) {
    $data = $request->validate(['email' => ['required', 'email', 'max:255'], 'postcode' => ['required', 'regex:'.Postcodes::PATTERN]]);
    WaitlistEntry::updateOrCreate(['email' => strtolower($data['email'])], ['postcode' => Postcodes::normalise($data['postcode'])]);

    return redirect()->route('home')->with('status', "Thanks. We'll email you when you can book near {$data['postcode']}.");
})->middleware('throttle:5,1')->name('waitlist');

// From the link in a rebooking reminder; signed, so it works without signing in.
Route::get('/reminders/off/{user}', function (User $user) {
    $user->update(['reminders_opted_out_at' => now()]);

    return redirect()->route('home')->with('status', 'Done. We won\'t send you rebooking reminders again.');
})->middleware('signed')->name('reminders.off');

// Anyone can put a booking together; the account is created or signed in to at the moment they hold the time.
Route::get('/book/{business:slug}/{service}', BookService::class)->scopeBindings()->name('book');

// Booking and paying don't wait for the email to be confirmed. Licence checks and reviews do.
Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/account/driver-check', DriverCheckForm::class)->name('driver-check');
    Route::post('/bookings/{booking}/review', [BookingController::class, 'review'])->name('bookings.review');
});

Route::middleware('auth')->group(function () {
    Route::get('/account/bookings', [BookingController::class, 'index'])->name('bookings.index');
    Route::get('/account/cars', ManageVehicles::class)->name('vehicles');
    Route::get('/bookings/{booking}', [BookingController::class, 'show'])->name('bookings.show');
    Route::get('/bookings/{booking}/return', [BookingController::class, 'return'])->name('bookings.return');
    Route::get('/bookings/{booking}/top-ups/{topUp}/return', [BookingController::class, 'topUpReturn'])->scopeBindings()->name('bookings.top-up-return');
    Route::get('/bookings/{booking}/calendar', CalendarController::class)->name('bookings.calendar');
    Route::post('/bookings/{booking}/release', [BookingController::class, 'release'])->name('bookings.release');
    Route::post('/bookings/{booking}/cancel', [BookingController::class, 'cancel'])->name('bookings.cancel');
    Route::post('/bookings/{booking}/problem', [BookingController::class, 'reportProblem'])->middleware('throttle:5,60')->name('bookings.problem');
});
