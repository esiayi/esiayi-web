<?php

use App\Domain\Accounts\Enums\BusinessStatus;
use App\Domain\Accounts\Enums\MemberRole;
use App\Domain\Accounts\Enums\UserRole;
use App\Domain\Accounts\Models\DetailerBusiness;
use App\Filament\Partner\Pages\Auth\Register;
use App\Filament\Partner\Pages\Tenancy\RegisterDetailerBusiness;
use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(fn () => Filament::setCurrentPanel(Filament::getPanel('partner')));

it('signs people up through the portal as detailers', function () {
    Livewire::test(Register::class)
        ->fillForm([
            'name' => 'Sam Shine',
            'email' => 'sam@example.com',
            'password' => 'a-long-password-123',
            'passwordConfirmation' => 'a-long-password-123',
            'terms' => true,
        ])
        ->call('register')
        ->assertHasNoFormErrors();

    $user = User::firstWhere('email', 'sam@example.com');
    expect($user->role)->toBe(UserRole::Detailer)->and($user->terms_accepted_at)->not->toBeNull();
});

it("won't list a detailer who hasn't agreed to the detailer terms", function () {
    Livewire::test(Register::class)
        ->fillForm([
            'name' => 'Sam Shine',
            'email' => 'sam@example.com',
            'password' => 'a-long-password-123',
            'passwordConfirmation' => 'a-long-password-123',
        ])
        ->call('register')
        ->assertHasFormErrors(['terms' => 'accepted']);

    expect(User::where('email', 'sam@example.com')->exists())->toBeFalse();
});

it('creates a pending business owned by the detailer', function () {
    $detailer = User::factory()->detailer()->create();

    $this->actingAs($detailer);
    Livewire::test(RegisterDetailerBusiness::class)
        ->fillForm(['name' => 'Shine On', 'service_mode' => 'both', 'base_postcode' => 'e1 6an'])
        ->call('register')
        ->assertHasNoFormErrors();

    $business = DetailerBusiness::firstWhere('slug', 'shine-on');
    expect($business->status)->toBe(BusinessStatus::Pending)
        ->and($business->base_postcode)->toBe('E1 6AN')
        ->and($business->members()->first()->pivot->role)->toBe(MemberRole::Owner)
        ->and($business->members()->first()->is($detailer))->toBeTrue();
});

it('gives businesses with the same name different web addresses', function () {
    DetailerBusiness::factory()->create(['name' => 'Shine On', 'slug' => 'shine-on']);

    $this->actingAs(User::factory()->detailer()->create());
    Livewire::test(RegisterDetailerBusiness::class)
        ->fillForm(['name' => 'Shine On', 'service_mode' => 'mobile', 'base_postcode' => 'SW1A 1AA'])
        ->call('register');

    expect(DetailerBusiness::where('slug', 'shine-on-2')->exists())->toBeTrue();
});

it('rejects a postcode that is not a UK one', function () {
    $this->actingAs(User::factory()->detailer()->create());

    Livewire::test(RegisterDetailerBusiness::class)
        ->fillForm(['name' => 'Shine On', 'service_mode' => 'mobile', 'base_postcode' => '12345'])
        ->call('register')
        ->assertHasFormErrors(['base_postcode']);
});
