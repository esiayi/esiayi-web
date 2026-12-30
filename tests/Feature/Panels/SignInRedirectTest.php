<?php

use App\Domain\Accounts\Models\DetailerBusiness;
use App\Models\User;
use Filament\Auth\Pages\Login;
use Filament\Facades\Filament;
use Livewire\Livewire;

it('does not send a detailer to the admin panel after signing in to the portal', function () {
    $detailer = User::factory()->detailer()->create(['password' => 'a-long-password']);
    DetailerBusiness::factory()->ownedBy($detailer)->create(['slug' => 'shine']);
    session(['url.intended' => url('/admin/bookings')]);
    Filament::setCurrentPanel(Filament::getPanel('partner'));

    Livewire::test(Login::class)
        ->fillForm(['email' => $detailer->email, 'password' => 'a-long-password'])
        ->call('authenticate')
        ->assertRedirect(Filament::getPanel('partner')->getUrl());
});

it('still returns a detailer to the portal page they asked for', function () {
    $detailer = User::factory()->detailer()->create(['password' => 'a-long-password']);
    DetailerBusiness::factory()->ownedBy($detailer)->create(['slug' => 'shine']);
    session(['url.intended' => url('/partner/shine/bookings')]);
    Filament::setCurrentPanel(Filament::getPanel('partner'));

    Livewire::test(Login::class)
        ->fillForm(['email' => $detailer->email, 'password' => 'a-long-password'])
        ->call('authenticate')
        ->assertRedirect(url('/partner/shine/bookings'));
});

it('does not send a customer into a panel after signing in on the site', function () {
    $customer = User::factory()->customer()->create(['password' => 'a-long-password']);

    $this->withSession(['url.intended' => url('/partner/shine/documents')])
        ->post('/login', ['email' => $customer->email, 'password' => 'a-long-password'])
        ->assertRedirect('/');
    auth()->logout();
    $this->withSession(['url.intended' => url('/account/cars')])
        ->post('/login', ['email' => $customer->email, 'password' => 'a-long-password'])
        ->assertRedirect(url('/account/cars'));
});
