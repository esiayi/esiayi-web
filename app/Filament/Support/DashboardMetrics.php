<?php

namespace App\Filament\Support;

use App\Domain\Accounts\Enums\BusinessStatus;
use App\Domain\Accounts\Models\BusinessDocument;
use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Enums\TopUpStatus;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Bookings\Models\BookingIssue;
use App\Domain\Bookings\Models\SizeTopUp;
use App\Domain\Fleet\Enums\DriverCheckStatus;
use App\Domain\Fleet\Models\DriverCheck;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** The numbers on the staff dashboard, by London day. */
final class DashboardMetrics
{
    public const DAYS = 14;

    /** @var array<string, array<string, int>> */
    private array $series = [];

    public function __construct(private readonly CarbonImmutable $today = new CarbonImmutable) {}

    public static function make(): self
    {
        return new self(now(config('app.display_timezone'))->toImmutable()->startOfDay());
    }

    /** @return Collection<int, CarbonImmutable> */
    public function days(): Collection
    {
        return collect(range(self::DAYS - 1, 0))->map(fn (int $back) => $this->today->subDays($back));
    }

    /** Paid by customers, less refunds. @return array<string, int> */
    public function takings(): array
    {
        return $this->series['takings'] ??= $this->daily(
            DB::table('payments')->whereNotNull('paid_at'),
            'paid_at',
            'sum(amount_pence - refunded_pence)',
        );
    }

    /** ESIAYI's fee on what wasn't refunded, plus courtesy car hire. @return array<string, int> */
    public function earned(): array
    {
        if (isset($this->series['earned'])) {
            return $this->series['earned'];
        }

        $fees = $this->daily(
            DB::table('bookings')->join('payments', 'payments.booking_id', '=', 'bookings.id')->whereNotNull('payments.paid_at'),
            'payments.paid_at',
            'sum(bookings.fee_pence * (payments.amount_pence - payments.refunded_pence) / payments.amount_pence)',
        );
        $hire = $this->daily(
            DB::table('booking_items')->join('payments', 'payments.booking_id', '=', 'booking_items.booking_id')
                ->whereNotNull('payments.paid_at')
                ->where('booking_items.kind', 'courtesy_car')
                ->whereColumn('payments.refunded_pence', '<', 'payments.amount_pence'),
            'payments.paid_at',
            'sum(booking_items.price_pence)',
        );

        return $this->series['earned'] = collect($fees)->map(fn (int $pence, string $day) => $pence + ($hire[$day] ?? 0))->all();
    }

    /** @return array<string, int> */
    public function bookings(): array
    {
        return $this->series['bookings'] ??= $this->daily(DB::table('bookings')->whereNotNull('confirmed_at'), 'confirmed_at', 'count(*)');
    }

    /**
     * The last seven days against the seven before.
     *
     * @param  array<string, int>  $series
     * @return array{now: int, before: int, change: ?int}
     */
    public static function week(array $series): array
    {
        $values = array_values($series);
        $now = array_sum(array_slice($values, -7));
        $before = array_sum(array_slice($values, -14, 7));

        return ['now' => $now, 'before' => $before, 'change' => $before > 0 ? (int) round(($now - $before) / $before * 100) : null];
    }

    public function owedToDetailers(): int
    {
        return (int) Booking::whereIn('status', [BookingStatus::Confirmed, BookingStatus::InProgress, BookingStatus::Completed])->sum('detailer_share_pence');
    }

    public function liveDetailers(): int
    {
        return DetailerBusiness::bookable()->count();
    }

    /** @return Collection<int, Booking> */
    public function todaysJobs(): Collection
    {
        return Booking::query()
            ->with(['business', 'customer', 'service.parent', 'station'])
            ->whereIn('status', [BookingStatus::Confirmed, BookingStatus::InProgress, BookingStatus::Completed, BookingStatus::PaidOut, BookingStatus::Disputed])
            ->whereBetween('starts_at', [$this->today, $this->today->endOfDay()])
            ->orderBy('starts_at')
            ->get();
    }

    public function nextJob(): ?Booking
    {
        return Booking::query()
            ->with('business')
            ->where('status', BookingStatus::Confirmed)
            ->where('starts_at', '>', $this->today->endOfDay())
            ->orderBy('starts_at')
            ->first();
    }

    /** @return array<string, int> */
    public function attention(): array
    {
        return [
            'problems' => BookingIssue::where('status', 'open')->count(),
            'detailers' => DetailerBusiness::where('status', BusinessStatus::Pending)->count(),
            'driver_checks' => DriverCheck::where('status', DriverCheckStatus::Pending)->count(),
            'documents' => BusinessDocument::whereNotNull('expires_at')->whereBetween('expires_at', [$this->today, $this->today->addDays(30)])->count(),
            'top_ups' => SizeTopUp::where('status', TopUpStatus::Pending)->count(),
        ];
    }

    /**
     * @return array<string, int>
     */
    private function daily(QueryBuilder $query, string $column, string $aggregate): array
    {
        $tz = config('app.display_timezone');
        $from = $this->today->subDays(self::DAYS - 1);

        $rows = $query
            ->where($column, '>=', $from->utc())
            ->selectRaw("to_char({$column} at time zone ?, 'YYYY-MM-DD') as day, {$aggregate} as total", [$tz])
            ->groupBy('day')
            ->pluck('total', 'day');

        return $this->days()->mapWithKeys(fn (CarbonImmutable $day) => [$day->toDateString() => (int) round((float) ($rows[$day->toDateString()] ?? 0))])->all();
    }
}
