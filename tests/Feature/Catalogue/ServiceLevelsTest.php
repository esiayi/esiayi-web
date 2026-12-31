<?php

use App\Domain\Bookings\Support\Quote;
use App\Domain\Catalogue\Enums\SizeClass;
use App\Domain\Catalogue\Models\Service;
use App\Domain\Catalogue\Models\ServiceCategory;
use App\Filament\Partner\Resources\Services\Pages\CreateService;
use App\Livewire\BookService;
use App\Models\User;
use Filament\Forms\Components\Repeater;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function () {
    atLondonTime('2027-03-01 08:00');
    Http::fake(['api.postcodes.io/*' => Http::response(['status' => 200, 'result' => ['latitude' => 51.501, 'longitude' => -0.1416]])]);
});

function advancedLevelFor(Service $base): Service
{
    $level = $base->levels()->create(['level_name' => 'Advanced', 'description' => 'Plus a machine polish']);
    $level->prices()->createMany([
        ['size_class' => 'small', 'price_pence' => 9500, 'duration_min' => 180],
        ['size_class' => 'medium', 'price_pence' => 11000, 'duration_min' => 210],
    ]);

    return $level->refresh();
}

it('lets a detailer add a Base and an Advanced level to one service', function () {
    Repeater::fake();
    $category = ServiceCategory::create(['name' => 'Full valet', 'slug' => 'full-valet']);
    $business = actingAsDetailer();

    Livewire::test(CreateService::class)
        ->fillForm([
            'service_category_id' => $category->id,
            'name' => 'Full valet',
            'mode' => 'mobile',
            'is_active' => true,
            'level_name' => 'Base',
            'prices' => [['size_class' => 'small', 'price_pence' => '60', 'duration_min' => 120]],
            'levels' => [[
                'level_name' => 'Advanced',
                'description' => 'Plus a machine polish',
                'is_active' => true,
                'prices' => [['size_class' => 'small', 'price_pence' => '95', 'duration_min' => 180]],
            ]],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $base = $business->services()->whereNull('parent_service_id')->sole();
    $level = $base->levels()->with('prices')->sole();
    expect($base->levelLabel())->toBe('Base')
        ->and($level->name)->toBe('Full valet Advanced')
        ->and($level->detailer_business_id)->toBe($business->id)
        ->and($level->mode)->toBe($base->mode)
        ->and($level->prices->sole()->price_pence)->toBe(9500);
});

it('keeps a level in step when its base service is renamed', function () {
    $base = bookableBusiness()->services()->sole();
    $level = advancedLevelFor($base);

    $base->update(['name' => 'Valet']);

    expect($level->refresh()->name)->toBe('Valet Advanced');
});

it('prices a level from its own prices but keeps the base service extras', function () {
    $business = bookableBusiness();
    $base = $business->services()->sole();
    $level = advancedLevelFor($base);

    $quote = Quote::make($level, SizeClass::Small, [$business->addOns()->sole()->id]);

    expect($quote->totalPence())->toBe(9500 + 1500)
        ->and($quote->durationMin())->toBe(180 + 30)
        ->and($quote->items[0]['name'])->toBe('Full valet Advanced');
});

it('lets the customer switch level and see the price for their car', function () {
    $business = bookableBusiness();
    $base = $business->services()->sole();
    $level = advancedLevelFor($base);
    $customer = User::factory()->customer()->create();
    carFor($customer);
    $this->actingAs($customer);

    Livewire::test(BookService::class, ['business' => $business, 'service' => $base])
        ->assertSee('Standard')
        ->assertSee('Advanced')
        ->assertSet('levelId', $base->id)
        ->assertSee('£60')
        ->set('levelId', $level->id)
        ->assertSee('Full valet Advanced')
        ->assertSee('£95');
});

it('opens a level link on the base service with that level chosen', function () {
    $business = bookableBusiness();
    $base = $business->services()->sole();
    $level = advancedLevelFor($base);
    $this->actingAs(User::factory()->customer()->create());

    Livewire::test(BookService::class, ['business' => $business, 'service' => $level])
        ->assertSet('serviceId', $base->id)
        ->assertSet('levelId', $level->id);
});

it('shows levels inside the one service on the detailer page', function () {
    $business = bookableBusiness();
    $base = $business->services()->sole();
    advancedLevelFor($base);

    $this->get(route('detailers.show', $business))
        ->assertOk()
        ->assertSee('Standard · from £60')
        ->assertSee('Advanced · from £95')
        ->assertDontSee('Full valet Advanced');
});

it('holds a booking on the level the customer chose, priced from that level', function () {
    $business = bookableBusiness();
    $base = $business->services()->sole();
    $level = advancedLevelFor($base);
    $customer = User::factory()->customer()->create();
    carFor($customer);
    $this->actingAs($customer);

    Livewire::test(BookService::class, ['business' => $business, 'service' => $base])
        ->set('levelId', $level->id)
        ->set('addressLine1', '10 Test Street')
        ->set('postcode', 'SW1A 2AA')
        ->set('date', '2027-03-02')
        ->set('startsAt', '2027-03-02T10:00:00Z')
        ->call('hold')
        ->assertHasNoErrors();

    $booking = $customer->bookings()->sole();
    expect($booking->service_id)->toBe($level->id)
        ->and($booking->total_pence)->toBe(9500)
        ->and($booking->items->first()->name)->toBe('Full valet Advanced');
});
