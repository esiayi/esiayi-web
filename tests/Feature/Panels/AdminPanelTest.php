<?php

use App\Models\User;

it('sends guests to the admin login', function () {
    $this->get('/admin')->assertRedirect('/admin/login');
});

it('lets ESIAYI staff into the admin panel', function () {
    $this->actingAs(User::factory()->staff()->create())
        ->get('/admin')
        ->assertOk();
});

it('keeps detailers and customers out of the admin panel', function (string $role) {
    $this->actingAs(User::factory()->{$role}()->create())
        ->get('/admin')
        ->assertForbidden();
})->with(['detailer' => 'detailer', 'customer' => 'customer']);

it('lets staff manage users', function () {
    $this->actingAs(User::factory()->staff()->create())
        ->get('/admin/users')
        ->assertOk();
});

it('shows the queue dashboard to staff only', function () {
    $this->actingAs(User::factory()->staff()->create())->get('/horizon')->assertOk();
    $this->actingAs(User::factory()->detailer()->create())->get('/horizon')->assertForbidden();
});
