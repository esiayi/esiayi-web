<?php

use App\Domain\Accounts\Models\DetailerBusiness;
use App\Models\User;

it('lets a detailer into their own business', function () {
    $detailer = User::factory()->detailer()->create();
    $business = DetailerBusiness::factory()->ownedBy($detailer)->create();

    $this->actingAs($detailer)
        ->get("/partner/{$business->slug}")
        ->assertOk();
});

it("hides other detailers' businesses", function () {
    $detailer = User::factory()->detailer()->create();
    DetailerBusiness::factory()->ownedBy($detailer)->create();
    $other = DetailerBusiness::factory()->ownedBy(User::factory()->detailer()->create())->create();

    $this->actingAs($detailer)
        ->get("/partner/{$other->slug}")
        ->assertNotFound();
});

it('asks a new detailer to set up their business first', function () {
    $this->actingAs(User::factory()->detailer()->create())
        ->get('/partner')
        ->assertRedirect('/partner/new');
});

it('asks detailers to verify their email first', function () {
    $detailer = User::factory()->detailer()->unverified()->create();
    $business = DetailerBusiness::factory()->ownedBy($detailer)->create();

    $this->actingAs($detailer)
        ->get("/partner/{$business->slug}")
        ->assertRedirectContains('/partner/email-verification');
});

it('keeps staff and customers out of the detailer portal', function (string $role) {
    $business = DetailerBusiness::factory()->ownedBy(User::factory()->detailer()->create())->create();

    $this->actingAs(User::factory()->{$role}()->create())
        ->get("/partner/{$business->slug}")
        ->assertForbidden();
})->with(['staff' => 'staff', 'customer' => 'customer']);
