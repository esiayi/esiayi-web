<?php

namespace App\Domain\Bookings\Models;

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Enums\TopUpStatus;
use App\Domain\Catalogue\Enums\SizeClass;
use App\Domain\Catalogue\Models\Service;
use App\Domain\Fleet\Enums\RentalStatus;
use App\Domain\Fleet\Models\Rental;
use App\Domain\Payments\Models\Payment;
use App\Domain\Payments\Models\Payout;
use App\Domain\Reviews\Models\Review;
use App\Domain\Scheduling\Models\Station;
use App\Domain\Vehicles\Models\Vehicle;
use App\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\DB;

#[Fillable([
    'customer_id', 'detailer_business_id', 'station_id', 'service_id', 'customer_vehicle_id',
    'vehicle_registration', 'vehicle_description', 'size_class', 'size_unsure', 'mode', 'status',
    'starts_at', 'ends_at', 'blocked_until', 'hold_expires_at', 'confirmed_at', 'on_the_way_at', 'started_at', 'completed_at',
    'reminded_day_before_at', 'reminded_soon_at', 'rebook_reminded_at', 'express_start_requested_at', 'detailer_notes', 'duration_min', 'total_pence', 'fee_pence', 'fee_kind', 'fee_percent', 'detailer_share_pence',
    'address_line_1', 'address_line_2', 'town', 'postcode', 'latitude', 'longitude', 'customer_notes',
])]
class Booking extends Model
{
    private const REFERENCE_ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';

    protected static function booted(): void
    {
        static::creating(function (self $booking) {
            $booking->reference ??= self::newReference();
        });
    }

    protected function casts(): array
    {
        return [
            'status' => BookingStatus::class,
            'mode' => ServiceMode::class,
            'size_class' => SizeClass::class,
            'size_unsure' => 'boolean',
            'starts_at' => 'immutable_datetime',
            'ends_at' => 'immutable_datetime',
            'blocked_until' => 'immutable_datetime',
            'hold_expires_at' => 'immutable_datetime',
            'confirmed_at' => 'immutable_datetime',
            'completed_at' => 'immutable_datetime',
            'on_the_way_at' => 'immutable_datetime',
            'started_at' => 'immutable_datetime',
            'reminded_day_before_at' => 'immutable_datetime',
            'reminded_soon_at' => 'immutable_datetime',
            'rebook_reminded_at' => 'immutable_datetime',
            'express_start_requested_at' => 'immutable_datetime',
            'fee_pence' => 'integer',
            'fee_percent' => 'float',
            'detailer_share_pence' => 'integer',
            'duration_min' => 'integer',
            'total_pence' => 'integer',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'reference';
    }

    /** @return BelongsTo<User, $this> */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    /** @return BelongsTo<DetailerBusiness, $this> */
    public function business(): BelongsTo
    {
        return $this->belongsTo(DetailerBusiness::class, 'detailer_business_id');
    }

    /** @return BelongsTo<Station, $this> */
    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }

    /** @return BelongsTo<Service, $this> */
    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class, 'customer_vehicle_id');
    }

    /** @return HasOne<Payment, $this> */
    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    /** @return HasOne<Payout, $this> */
    public function payout(): HasOne
    {
        return $this->hasOne(Payout::class);
    }

    /** @return HasOne<Rental, $this> */
    public function rental(): HasOne
    {
        return $this->hasOne(Rental::class);
    }

    /** @return HasMany<JobPhoto, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(JobPhoto::class)->orderBy('id');
    }

    /** @return HasMany<BookingIssue, $this> */
    public function issues(): HasMany
    {
        return $this->hasMany(BookingIssue::class);
    }

    /** @return HasOne<Review, $this> */
    public function review(): HasOne
    {
        return $this->hasOne(Review::class);
    }

    /** Within the window after completion when the customer can still report a problem. */
    public function canReportProblem(): bool
    {
        return $this->status === BookingStatus::Completed
            && $this->completed_at?->isAfter(now()->subHours(config('bookings.problem_window_hours')))
            && ! $this->issues()->where('status', 'open')->exists();
    }

    public function canBeReviewed(): bool
    {
        return in_array($this->status, [BookingStatus::Completed, BookingStatus::PaidOut], true) && ! $this->review()->exists();
    }

    /** @return HasMany<BookingItem, $this> */
    public function items(): HasMany
    {
        return $this->hasMany(BookingItem::class);
    }

    /** @return HasMany<BookingMessage, $this> */
    public function messages(): HasMany
    {
        return $this->hasMany(BookingMessage::class)->orderBy('id');
    }

    /** @return HasMany<SizeTopUp, $this> */
    public function topUps(): HasMany
    {
        return $this->hasMany(SizeTopUp::class)->orderBy('id');
    }

    /** Whether the job falls inside the 14-day period the customer has to cancel an online booking. */
    public function startsWithinCoolingOff(): bool
    {
        return $this->starts_at->lessThan(($this->created_at ?? now())->addDays(14));
    }

    /** The booking page for this same job again: same detailer, level, car, place and extras. */
    public function rebookUrl(): string
    {
        return route('book', [$this->business, $this->service_id]).'?again='.$this->reference;
    }

    public function pendingTopUp(): ?SizeTopUp
    {
        return $this->topUps->firstWhere('status', TopUpStatus::Pending);
    }

    /** @return HasMany<BookingEvent, $this> */
    public function events(): HasMany
    {
        return $this->hasMany(BookingEvent::class)->orderBy('id');
    }

    /** Bookings that take up time: live ones, and holds that haven't run out. */
    public function scopeBlocking(Builder $query): void
    {
        $query->whereIn('status', BookingStatus::blocking())
            ->where(fn (Builder $q) => $q
                ->where('status', '!=', BookingStatus::PendingPayment)
                ->orWhere('hold_expires_at', '>', now()));
    }

    /** Holds whose time ran out but that haven't been marked expired yet. */
    public function scopeStaleHolds(Builder $query): void
    {
        $query->where('status', BookingStatus::PendingPayment)->where('hold_expires_at', '<=', now());
    }

    public function isHeld(): bool
    {
        return $this->status === BookingStatus::PendingPayment && $this->hold_expires_at->isFuture();
    }

    /** The only way to change a booking's status. Writes the history row in the same transaction. */
    public function moveTo(BookingStatus $to, ?User $actor = null, ?string $note = null): void
    {
        if (! $this->status->canBecome($to)) {
            throw new DomainException("A booking can't go from {$this->status->value} to {$to->value}.");
        }

        DB::transaction(function () use ($to, $actor, $note) {
            $from = $this->status;
            $this->update(['status' => $to]);
            $this->events()->create([
                'from_status' => $from,
                'to_status' => $to,
                'actor_id' => $actor?->id,
                'note' => $note,
            ]);

            // A courtesy car only goes with a live booking.
            if (! $to->blocksTime()) {
                $this->rental()->where('status', RentalStatus::Reserved)->update(['status' => RentalStatus::Cancelled]);
            }
        });
    }

    public static function newReference(): string
    {
        do {
            $reference = 'ES';
            for ($i = 0; $i < 6; $i++) {
                $reference .= self::REFERENCE_ALPHABET[random_int(0, strlen(self::REFERENCE_ALPHABET) - 1)];
            }
        } while (static::where('reference', $reference)->exists());

        return $reference;
    }
}
