<?php

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Scheduling\Models\Station;
use App\Filament\Partner\Resources\Stations\Pages\CreateStation;
use App\Filament\Partner\Resources\TimeOffs\Pages\ManageTimeOffs;
use Filament\Forms\Components\Repeater;
use Illuminate\Database\QueryException;
use Livewire\Livewire;

beforeEach(fn () => Repeater::fake());

it('saves a van with its working hours', function () {
    $business = actingAsDetailer(['service_mode' => ServiceMode::Mobile]);

    Livewire::test(CreateStation::class)
        ->fillForm([
            'name' => 'Van 1', 'kind' => 'van', 'travel_buffer_min' => 30, 'is_active' => true,
            'openingHours' => [
                ['days' => [1, 2, 3, 4, 5], 'opens_at' => '08:00', 'closes_at' => '18:00'],
                ['days' => [6], 'opens_at' => '09:00', 'closes_at' => '13:00'],
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $van = $business->stations()->with('openingHours')->sole();
    expect($van->openingHours->map->summary()->all())->toBe(['Mon–Fri 08:00–18:00', 'Sat 09:00–13:00']);
});

it('refuses hours that finish before they start', function () {
    actingAsDetailer(['service_mode' => ServiceMode::Mobile]);

    Livewire::test(CreateStation::class)
        ->fillForm([
            'name' => 'Van 1', 'kind' => 'van', 'travel_buffer_min' => 30,
            'openingHours' => [['days' => [1], 'opens_at' => '14:00', 'closes_at' => '10:00']],
        ])
        ->call('create')
        ->assertHasErrors();

    expect(Station::count())->toBe(0);
});

it('has the database refuse impossible hours too', function () {
    $business = actingAsDetailer();
    $van = $business->stations()->create(['name' => 'Van 1', 'kind' => 'van']);

    expect(fn () => $van->openingHours()->create(['days' => [1], 'opens_at' => '14:00', 'closes_at' => '10:00']))
        ->toThrow(QueryException::class);
});

it('only offers bays to businesses that have a unit', function () {
    actingAsDetailer(['service_mode' => ServiceMode::Mobile]);

    Livewire::test(CreateStation::class)
        ->fillForm(['name' => 'Bay A', 'kind' => 'bay', 'travel_buffer_min' => 0,
            'openingHours' => [['days' => [1], 'opens_at' => '09:00', 'closes_at' => '17:00']]])
        ->call('create')
        ->assertHasFormErrors(['kind']);
});

it('refuses time off that ends before it starts', function () {
    actingAsDetailer();

    Livewire::test(ManageTimeOffs::class)
        ->callAction('create', data: ['starts_at' => '2027-03-10 09:00', 'ends_at' => '2027-03-09 17:00'])
        ->assertHasActionErrors(['ends_at']);
});
