<?php

use App\Domain\Catalogue\Models\ServiceCategory;
use App\Domain\Reviews\Models\Review;
use App\Models\User;
use Illuminate\Support\Facades\Cache;

beforeEach(function () {
    atLondonTime('2027-03-01 08:00');
    Cache::flush();
});

it('shows live prices, top detailers and their next free time', function () {
    $business = bookableBusiness(['name' => 'Bright Detailing']);

    $this->get('/')
        ->assertOk()
        ->assertSeeText('Showroom shine.')
        ->assertSeeText('From £60')
        ->assertSeeText('Bright Detailing')
        ->assertSeeText('Next free Mon 1 Mar, 10:00');
});

it("promises only what's true about paying", function () {
    $this->get('/')->assertOk()
        ->assertSee('Free to cancel up to '.config('bookings.cancellation.full_refund_until_hours_before').'h before')
        ->assertDontSee('Paid only after the job');
});

it('only shows the overall rating once there are enough reviews to mean something', function () {
    $business = bookableBusiness();
    $customer = User::factory()->customer()->create();

    $this->get('/')->assertDontSeeText('from 1 reviews');

    foreach (range(1, 10) as $n) {
        $booking = $business->bookings()->create([
            'customer_id' => $customer->id, 'station_id' => $business->stations()->first()->id, 'vehicle_registration' => "R{$n}", 'size_class' => 'small',
            'mode' => 'mobile', 'status' => 'paid_out', 'starts_at' => now()->subDays($n), 'ends_at' => now()->subDays($n)->addHour(), 'blocked_until' => now()->subDays($n)->addHour(),
            'duration_min' => 60, 'total_pence' => 1000, 'address_line_1' => '1 Road', 'postcode' => 'SW1A 1AA',
        ]);
        Review::create(['booking_id' => $booking->id, 'detailer_business_id' => $business->id, 'customer_id' => $customer->id, 'rating' => 5, 'comment' => "Great job {$n}"]);
    }
    Cache::flush();

    $this->get('/')->assertSeeText('5.0 from 10 reviews');
});

it('never makes up prices for services nobody offers yet', function () {
    bookableBusiness();
    ServiceCategory::firstOrCreate(['slug' => 'ceramic-coating'], ['name' => 'Ceramic coating', 'sort' => 60]);

    $page = $this->get('/')->assertSeeText('Ceramic coating');

    // Only the full valet has a live price; ceramic coating gets no made-up one.
    expect(substr_count(strip_tags($page->getContent()), 'From £'))->toBe(1);
});
