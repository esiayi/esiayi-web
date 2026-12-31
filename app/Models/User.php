<?php

namespace App\Models;

use App\Domain\Accounts\Enums\UserRole;
use App\Domain\Accounts\Models\BusinessMember;
use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Fleet\Models\DriverCheck;
use App\Domain\Vehicles\Models\Vehicle;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthentication;
use Filament\Auth\MultiFactor\App\Concerns\InteractsWithAppAuthenticationRecovery;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasTenants;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Collection;

#[Fillable(['name', 'email', 'phone', 'password', 'role', 'stripe_customer_id', 'terms_accepted_at', 'reminders_opted_out_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, HasTenants, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, InteractsWithAppAuthentication, InteractsWithAppAuthenticationRecovery, Notifiable;

    protected $attributes = [
        'role' => 'customer',
    ];

    protected function casts(): array
    {
        return [
            'reminders_opted_out_at' => 'datetime',
            'email_verified_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
        ];
    }

    /** @return BelongsToMany<DetailerBusiness, $this> */
    public function businesses(): BelongsToMany
    {
        return $this->belongsToMany(DetailerBusiness::class, 'business_members')
            ->using(BusinessMember::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    /** @return HasMany<Vehicle, $this> */
    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'customer_id');
    }

    /** @return HasMany<DriverCheck, $this> */
    public function driverChecks(): HasMany
    {
        return $this->hasMany(DriverCheck::class);
    }

    public function latestDriverCheck(): ?DriverCheck
    {
        return $this->driverChecks()->latest('id')->first();
    }

    public function isStaff(): bool
    {
        return $this->role === UserRole::Staff;
    }

    public function isDetailer(): bool
    {
        return $this->role === UserRole::Detailer;
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return match ($panel->getId()) {
            'admin' => $this->isStaff(),
            'partner' => $this->isDetailer(),
            default => false,
        };
    }

    public function getTenants(Panel $panel): Collection
    {
        return $this->businesses;
    }

    public function canAccessTenant(Model $tenant): bool
    {
        return $this->businesses()->whereKey($tenant->getKey())->exists();
    }

    /** Texts go to the phone number on the account. */
    public function routeNotificationForSms(): ?string
    {
        return $this->phone;
    }
}
