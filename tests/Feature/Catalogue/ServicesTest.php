<?php

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Catalogue\Models\Service;
use App\Domain\Catalogue\Models\ServiceCategory;
use App\Filament\Partner\Resources\Services\Pages\CreateService;
use App\Filament\Partner\Resources\Services\Pages\ListServices;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Forms\Components\Repeater;
use Livewire\Livewire;

beforeEach(function () {
    Repeater::fake();
    $this->category = ServiceCategory::create(['name' => 'Full valet', 'slug' => 'full-valet']);
});

function serviceData(array $overrides = []): array
{
    return [
        'service_category_id' => test()->category->id,
        'name' => 'Full valet',
        'mode' => 'mobile',
        'is_active' => true,
        'prices' => [
            ['size_class' => 'small', 'price_pence' => '45.50', 'duration_min' => 120],
            ['size_class' => 'large', 'price_pence' => '60', 'duration_min' => 180],
        ],
        ...$overrides,
    ];
}

it('saves a service with a price and time for each car size, in pence', function () {
    $business = actingAsDetailer();

    Livewire::test(CreateService::class)
        ->fillForm(serviceData())
        ->call('create')
        ->assertHasNoFormErrors();

    $service = $business->services()->with('prices')->sole();
    expect($service->prices->pluck('price_pence', 'size_class.value')->sortKeys()->all())
        ->toBe(['large' => 6000, 'small' => 4550]);
});

it('only offers ways of working the business does', function () {
    actingAsDetailer(['service_mode' => ServiceMode::Mobile]);

    Livewire::test(CreateService::class)
        ->fillForm(serviceData(['mode' => 'unit']))
        ->call('create')
        ->assertHasFormErrors(['mode']);

    expect(Service::count())->toBe(0);
});

it('refuses the same car size twice', function () {
    actingAsDetailer();

    Livewire::test(CreateService::class)
        ->fillForm(serviceData(['prices' => [
            ['size_class' => 'small', 'price_pence' => '40', 'duration_min' => 60],
            ['size_class' => 'small', 'price_pence' => '50', 'duration_min' => 60],
        ]]))
        ->call('create')
        ->assertHasErrors();

    expect(Service::count())->toBe(0);
});

it("never shows one detailer another detailer's services", function () {
    $other = DetailerBusiness::factory()->ownedBy(User::factory()->detailer()->create())->create();
    $theirs = $other->services()->create(['service_category_id' => $this->category->id, 'name' => 'Theirs', 'mode' => 'mobile']);

    $business = actingAsDetailer();
    $mine = $business->services()->create(['service_category_id' => $this->category->id, 'name' => 'Mine', 'mode' => 'mobile']);

    Livewire::test(ListServices::class)
        ->assertCanSeeTableRecords([$mine])
        ->assertCanNotSeeTableRecords([$theirs]);

    $this->get("/partner/{$business->slug}/services/{$theirs->id}/edit")->assertNotFound();
});

it('lets a detailer create an add-on while setting up a service and attaches it', function () {
    $business = actingAsDetailer();

    Livewire::test(CreateService::class)
        ->fillForm(serviceData())
        ->callAction(TestAction::make('createOption')->schemaComponent('addOns', 'form'), ['name' => 'Pet hair removal', 'price_pence' => '15', 'duration_min' => 20, 'is_active' => true])
        ->assertHasNoFormErrors()
        ->call('create')
        ->assertHasNoFormErrors();

    $service = $business->services()->with('addOns')->sole();
    expect($service->addOns->pluck('name')->all())->toBe(['Pet hair removal'])
        ->and($service->addOns->first()->price_pence)->toBe(1500)
        ->and($service->addOns->first()->detailer_business_id)->toBe($business->id);
});
