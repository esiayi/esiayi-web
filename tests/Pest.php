<?php

use App\Domain\Accounts\Jobs\LocateBusinessPostcode;
use App\Domain\Accounts\Models\DetailerBusiness;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->beforeEach(function () {
        Http::preventStrayRequests();
        // Postcode lookups call postcodes.io; tests run the job directly when they need it.
        Queue::fake([LocateBusinessPostcode::class]);
    })
    ->in('Feature');

/** Signs in as the owner of a new business and makes it the current team in the detailer portal. */
function actingAsDetailer(array $business = []): DetailerBusiness
{
    $owner = User::factory()->detailer()->create();
    $model = DetailerBusiness::factory()->ownedBy($owner)->create($business);

    test()->actingAs($owner);
    Filament::setCurrentPanel(Filament::getPanel('partner'));
    Filament::setTenant($model);
    // Requests boot the panel in middleware; Livewire tests have to do it here, or team scoping is skipped.
    Filament::bootCurrentPanel();

    return $model;
}

function actingAsStaff(): User
{
    $staff = User::factory()->staff()->create();

    test()->actingAs($staff);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::bootCurrentPanel();

    return $staff;
}
