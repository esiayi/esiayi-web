<?php

namespace App\Domain\Accounts\Models;

use App\Domain\Accounts\Enums\BusinessStatus;
use App\Domain\Accounts\Enums\MemberRole;
use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Accounts\Jobs\LocateBusinessPostcode;
use App\Domain\Accounts\Support\Readiness;
use App\Domain\Catalogue\Models\AddOn;
use App\Domain\Catalogue\Models\Service;
use App\Domain\Scheduling\Models\Station;
use App\Domain\Scheduling\Models\TimeOff;
use App\Models\User;
use Database\Factories\Accounts\DetailerBusinessFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable([
    'name', 'slug', 'phone', 'about', 'status', 'service_mode', 'base_postcode', 'coverage_km',
    'latitude', 'longitude', 'payouts_enabled', 'approved_at', 'approved_by', 'status_reason',
])]
class DetailerBusiness extends Model
{
    /** @use HasFactory<DetailerBusinessFactory> */
    use HasFactory;

    public const POSTCODE_PATTERN = '/^[A-Z]{1,2}[0-9][A-Z0-9]? ?[0-9][A-Z]{2}$/i';

    protected $attributes = [
        'status' => 'pending',
    ];

    protected static function booted(): void
    {
        static::saved(function (self $business) {
            if ($business->wasChanged('base_postcode') || $business->wasRecentlyCreated) {
                LocateBusinessPostcode::dispatch($business);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'status' => BusinessStatus::class,
            'service_mode' => ServiceMode::class,
            'coverage_km' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
            'payouts_enabled' => 'boolean',
            'approved_at' => 'datetime',
        ];
    }

    protected static function newFactory(): DetailerBusinessFactory
    {
        return DetailerBusinessFactory::new();
    }

    /** @return BelongsToMany<User, $this> */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'business_members')
            ->using(BusinessMember::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    /** @return BelongsToMany<User, $this> */
    public function owners(): BelongsToMany
    {
        return $this->members()->wherePivot('role', MemberRole::Owner->value);
    }

    /** @return BelongsTo<User, $this> */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** @return HasMany<BusinessDocument, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(BusinessDocument::class);
    }

    /** @return HasMany<Service, $this> */
    public function services(): HasMany
    {
        return $this->hasMany(Service::class);
    }

    /** @return HasMany<AddOn, $this> */
    public function addOns(): HasMany
    {
        return $this->hasMany(AddOn::class);
    }

    /** @return HasMany<Station, $this> */
    public function stations(): HasMany
    {
        return $this->hasMany(Station::class);
    }

    /** @return HasMany<TimeOff, $this> */
    public function timeOff(): HasMany
    {
        return $this->hasMany(TimeOff::class);
    }

    public function addMember(User $user, MemberRole $role): void
    {
        $this->members()->attach($user, ['role' => $role->value]);
    }

    public function readiness(): Readiness
    {
        return Readiness::for($this);
    }

    /** Whether customers can find and book this business. */
    public function isBookable(): bool
    {
        return $this->readiness()->isComplete();
    }

    /** "n19gu" or "N1 9GU " becomes "N1 9GU". */
    public static function normalisePostcode(string $postcode): string
    {
        $compact = strtoupper(preg_replace('/\s+/', '', $postcode));

        return substr($compact, 0, -3).' '.substr($compact, -3);
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'detailer';
        $slug = $base;

        for ($n = 2; static::where('slug', $slug)->exists(); $n++) {
            $slug = "{$base}-{$n}";
        }

        return $slug;
    }
}
