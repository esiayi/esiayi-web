<?php

namespace App\Domain\Accounts\Models;

use App\Domain\Accounts\Enums\BusinessStatus;
use App\Domain\Accounts\Enums\DocumentType;
use App\Domain\Accounts\Enums\MemberRole;
use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Accounts\Jobs\LocateBusinessPostcode;
use App\Domain\Accounts\Support\Readiness;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Catalogue\Models\AddOn;
use App\Domain\Catalogue\Models\Service;
use App\Domain\Reviews\Models\Review;
use App\Domain\Scheduling\Models\Station;
use App\Domain\Scheduling\Models\TimeOff;
use App\Models\User;
use Database\Factories\Accounts\DetailerBusinessFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Fillable([
    'name', 'slug', 'phone', 'about', 'cover_photo_path', 'status', 'service_mode', 'base_postcode', 'coverage_miles', 'unit_address',
    'latitude', 'longitude', 'payouts_enabled', 'stripe_account_id', 'approved_at', 'approved_by', 'status_reason',
    'legal_type', 'company_number', 'owner_date_of_birth', 'owner_ni_number', 'registered_address', 'no_run_off_confirmed_at', 'vat_number', 'owner_utr', 'calendar_token', 'min_notice_minutes', 'max_days_ahead',
])]
class DetailerBusiness extends Model
{
    /** @use HasFactory<DetailerBusinessFactory> */
    use HasFactory;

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
            'owner_date_of_birth' => 'date',
            'owner_ni_number' => 'encrypted',
            'owner_utr' => 'encrypted',
            'no_run_off_confirmed_at' => 'immutable_datetime',
            'status' => BusinessStatus::class,
            'service_mode' => ServiceMode::class,
            'coverage_miles' => 'integer',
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

    /** @return HasMany<Booking, $this> */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    /** @return HasMany<Review, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function addMember(User $user, MemberRole $role): void
    {
        $this->members()->attach($user, ['role' => $role->value]);
    }

    public function readiness(): Readiness
    {
        return Readiness::for($this);
    }

    public function hasBlocked(User $customer): bool
    {
        return DB::table('blocked_customers')->where('detailer_business_id', $this->id)->where('user_id', $customer->id)->exists();
    }

    /** The link a calendar app subscribes to for this business's jobs, made the first time it's asked for. */
    public function calendarFeedUrl(): string
    {
        if (! $this->calendar_token) {
            $this->update(['calendar_token' => Str::random(40)]);
        }

        return route('calendar.business', $this->calendar_token);
    }

    /** What HMRC's platform reporting needs from this seller that we don't have yet. @return list<string> */
    public function missingTaxDetails(): array
    {
        return array_keys(array_filter([
            'legal type' => ! $this->legal_type,
            'registered address' => ! $this->registered_address,
            'company number' => $this->legal_type === 'company' && ! $this->company_number,
            'date of birth' => $this->legal_type === 'sole_trader' && ! $this->owner_date_of_birth,
            'National Insurance number or UTR' => $this->legal_type === 'sole_trader' && ! $this->owner_ni_number && ! $this->owner_utr,
        ]));
    }

    /** Whether customers can find and book this business. */
    public function isBookable(): bool
    {
        return $this->readiness()->isComplete();
    }

    /** The same rules as isBookable(), as a query, for search. */
    public function scopeBookable(Builder $query): void
    {
        $query->where('status', BusinessStatus::Approved)
            ->where('payouts_enabled', true)
            ->whereNotNull('latitude')
            ->where(fn (Builder $q) => $q->where('service_mode', ServiceMode::Unit)->orWhereNotNull('coverage_miles'))
            ->where(fn (Builder $q) => $q->where('service_mode', ServiceMode::Mobile)->orWhere(fn (Builder $q) => $q->whereNotNull('unit_address')->where('unit_address', '!=', '')))
            ->whereHas('documents', fn (Builder $q) => $q
                ->where('type', DocumentType::PublicLiabilityInsurance)
                ->where(fn (Builder $q) => $q->whereNull('expires_at')->orWhere('expires_at', '>=', today())))
            ->whereHas('services', fn (Builder $q) => $q->where('is_active', true)->has('prices'))
            ->whereHas('stations', fn (Builder $q) => $q->where('is_active', true)->has('openingHours'));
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
