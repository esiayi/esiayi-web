<?php

use App\Domain\Accounts\Actions\ChangeBusinessStatus;
use App\Domain\Accounts\Enums\BusinessStatus;
use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Accounts\Notifications\BusinessStatusChanged;
use App\Filament\Resources\DetailerBusinesses\Pages\ViewDetailerBusiness;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    Notification::fake();
    $this->owner = User::factory()->detailer()->create();
    $this->business = DetailerBusiness::factory()->ownedBy($this->owner)->create();
});

it('lets staff approve a business and emails the owner', function () {
    $staff = actingAsStaff();

    Livewire::test(ViewDetailerBusiness::class, ['record' => $this->business->getRouteKey()])
        ->callAction('approve')
        ->assertHasNoActionErrors();

    expect($this->business->refresh())
        ->status->toBe(BusinessStatus::Approved)
        ->approved_by->toBe($staff->id)
        ->approved_at->not->toBeNull();
    Notification::assertSentTo($this->owner, BusinessStatusChanged::class);
});

it('needs a reason to reject, and shows it to the detailer', function () {
    actingAsStaff();

    Livewire::test(ViewDetailerBusiness::class, ['record' => $this->business->getRouteKey()])
        ->callAction('reject', data: ['reason' => ''])
        ->assertHasActionErrors(['reason' => 'required']);

    expect($this->business->refresh()->status)->toBe(BusinessStatus::Pending);

    Livewire::test(ViewDetailerBusiness::class, ['record' => $this->business->getRouteKey()])
        ->callAction('reject', data: ['reason' => 'The insurance certificate has expired.'])
        ->assertHasNoActionErrors();

    expect($this->business->refresh())
        ->status->toBe(BusinessStatus::Rejected)
        ->status_reason->toBe('The insurance certificate has expired.');
});

it('only offers moves that make sense', function () {
    actingAsStaff();

    Livewire::test(ViewDetailerBusiness::class, ['record' => $this->business->getRouteKey()])
        ->assertActionVisible('approve')
        ->assertActionVisible('reject')
        ->assertActionHidden('suspend');
});

it('refuses status changes from anyone but staff', function () {
    expect(fn () => app(ChangeBusinessStatus::class)($this->business, BusinessStatus::Approved, $this->owner))
        ->toThrow(DomainException::class);
});

it('refuses to reject a business that is already approved', function () {
    $this->business->update(['status' => BusinessStatus::Approved]);

    expect(fn () => app(ChangeBusinessStatus::class)($this->business, BusinessStatus::Rejected, User::factory()->staff()->create(), 'No'))
        ->toThrow(DomainException::class);
});

it('makes staff set up two-factor login before using the admin panel', function () {
    $this->actingAs(User::factory()->staff()->create(['app_authentication_secret' => null]))
        ->get('/admin')
        ->assertRedirectContains('multi-factor');
});
