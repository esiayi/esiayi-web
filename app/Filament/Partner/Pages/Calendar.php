<?php

namespace App\Filament\Partner\Pages;

use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Scheduling\Models\Station;
use App\Domain\Scheduling\Models\TimeOff;
use App\Filament\Partner\Resources\Bookings\BookingResource;
use App\Filament\Partner\Resources\TimeOffs\TimeOffResource;
use App\Support\Format;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;
use Livewire\Attributes\Url;

/** The detailer's week or day, one lane per van or bay, with their working hours and time off. */
class Calendar extends Page
{
    public const HOUR_HEIGHT = 56;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    protected static ?int $navigationSort = -1;

    protected string $view = 'filament.partner.pages.calendar';

    protected ?string $subheading = 'Your jobs by van or bay. Open one to run it on the day.';

    #[Url]
    public string $mode = 'week';

    #[Url]
    public ?string $date = null;

    #[Url]
    public ?int $station = null;

    public function mount(): void
    {
        $this->mode = in_array($this->mode, ['week', 'day'], true) ? $this->mode : 'week';
        $this->date = $this->anchor()->toDateString();
    }

    public function previous(): void
    {
        $this->date = $this->anchor()->sub($this->mode === 'week' ? '1 week' : '1 day')->toDateString();
    }

    public function next(): void
    {
        $this->date = $this->anchor()->add($this->mode === 'week' ? '1 week' : '1 day')->toDateString();
    }

    public function today(): void
    {
        $this->date = now(config('app.display_timezone'))->toDateString();
    }

    public function showDay(string $date): void
    {
        $this->mode = 'day';
        $this->date = $date;
    }

    public function setMode(string $mode): void
    {
        $this->mode = $mode === 'day' ? 'day' : 'week';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('timeOff')
                ->label('Add time off')
                ->icon(Heroicon::OutlinedNoSymbol)
                ->color('gray')
                ->url(TimeOffResource::getUrl()),
        ];
    }

    private function anchor(): CarbonImmutable
    {
        $tz = config('app.display_timezone');

        try {
            return $this->date ? CarbonImmutable::createFromFormat('Y-m-d', $this->date, $tz)->startOfDay() : now($tz)->toImmutable()->startOfDay();
        } catch (\Throwable) {
            return now($tz)->toImmutable()->startOfDay();
        }
    }

    protected function getViewData(): array
    {
        /** @var DetailerBusiness $business */
        $business = Filament::getTenant();
        $tz = config('app.display_timezone');
        $anchor = $this->anchor();
        $days = $this->mode === 'week'
            ? collect(range(0, 6))->map(fn (int $i) => $anchor->startOfWeek()->addDays($i))
            : collect([$anchor]);
        $from = $days->first();
        $to = $days->last()->endOfDay();

        $allStations = $business->stations()->where('is_active', true)->with('openingHours')->orderBy('name')->get();
        $stations = $this->station ? $allStations->where('id', $this->station)->values() : $allStations;
        // A lane per van or bay on a single day; across a week, columns only split where jobs overlap.
        $byStation = $this->mode === 'day' && $stations->count() > 1;
        $laneOf = $stations->pluck('id')->flip();
        $lanes = $byStation ? $stations->count() : 1;

        $bookings = $business->bookings()
            ->with(['service.parent', 'customer'])
            ->whereIn('status', [BookingStatus::PendingPayment, BookingStatus::Confirmed, BookingStatus::InProgress, BookingStatus::Completed, BookingStatus::PaidOut, BookingStatus::Disputed])
            ->where(fn ($q) => $q->where('status', '!=', BookingStatus::PendingPayment)->orWhere('hold_expires_at', '>', now()))
            ->where('starts_at', '<', $to)->where('ends_at', '>', $from)
            ->when($this->station, fn ($q) => $q->where('station_id', $this->station))
            ->orderBy('starts_at')
            ->get();

        $timeOff = TimeOff::where('detailer_business_id', $business->id)
            ->where('starts_at', '<', $to)->where('ends_at', '>', $from)
            ->when($this->station, fn ($q) => $q->where(fn ($w) => $w->whereNull('station_id')->orWhere('station_id', $this->station)))
            ->get();

        [$startHour, $endHour] = $this->hourRange($stations, $bookings);
        $now = now($tz);

        $columns = $days->map(function (CarbonImmutable $day) use ($bookings, $timeOff, $stations, $laneOf, $lanes, $byStation, $startHour, $endHour, $now) {
            $dayStart = $day->setTime($startHour, 0);
            $dayEnd = $day->setTime($endHour, 0);
            $place = function (CarbonImmutable $start, CarbonImmutable $end) use ($dayStart, $dayEnd): ?array {
                $start = $start->max($dayStart);
                $end = $end->min($dayEnd);

                return $end->gt($start) ? [
                    'top' => $dayStart->diffInMinutes($start) / 60 * self::HOUR_HEIGHT,
                    'height' => max(22, $start->diffInMinutes($end) / 60 * self::HOUR_HEIGHT),
                ] : null;
            };
            $lane = fn (?int $stationId) => ['left' => ($stationId !== null && $laneOf->has($stationId) ? $laneOf[$stationId] : 0) / $lanes * 100, 'width' => 100 / $lanes];

            $events = $bookings
                ->filter(fn (Booking $b) => Format::local($b->starts_at)->isSameDay($day) || Format::local($b->ends_at)->isSameDay($day))
                ->map(fn (Booking $b) => ($spot = $place(Format::local($b->starts_at), Format::local($b->ends_at))) ? [
                    ...$spot,
                    ...$lane($b->station_id),
                    'booking' => $b,
                    'url' => BookingResource::getUrl('view', ['record' => $b]),
                    'time' => Format::local($b->starts_at)->format('H:i').' to '.Format::local($b->ends_at)->format('H:i'),
                ] : null)
                ->filter()->values();

            if (! $byStation) {
                $events = self::spreadOverlaps($events);
            }

            $blocks = $timeOff
                ->map(fn (TimeOff $t) => ($spot = $place(Format::local($t->starts_at), Format::local($t->ends_at))) ? [
                    ...$spot,
                    ...($t->station_id && $byStation ? $lane($t->station_id) : ['left' => 0, 'width' => 100]),
                    'reason' => $t->reason ?: 'Time off',
                ] : null)
                ->filter()->values();

            $gapsFor = function (Station $station) use ($day, $dayStart, $dayEnd): array {
                $open = $station->openingHours
                    ->filter(fn ($h) => in_array($day->dayOfWeekIso, array_map('intval', $h->days), true))
                    ->map(fn ($h) => [$day->setTimeFromTimeString($h->opens_at), $day->setTimeFromTimeString($h->closes_at)])
                    ->sortBy(fn ($r) => $r[0])->values();

                $gaps = [];
                $cursor = $dayStart;
                foreach ($open as [$opens, $closes]) {
                    if ($opens->gt($cursor)) {
                        $gaps[] = [$cursor, $opens->min($dayEnd)];
                    }
                    $cursor = $cursor->max($closes);
                }
                if ($cursor->lt($dayEnd)) {
                    $gaps[] = [$cursor, $dayEnd];
                }

                return array_values(array_filter($gaps, fn ($g) => $g[1]->gt($g[0])));
            };
            $shade = fn (array $gap, array $lanePlace) => [
                'top' => $dayStart->diffInMinutes($gap[0]) / 60 * self::HOUR_HEIGHT,
                'height' => $gap[0]->diffInMinutes($gap[1]) / 60 * self::HOUR_HEIGHT,
                ...$lanePlace,
            ];

            if ($byStation) {
                $closed = $stations->flatMap(fn (Station $station) => collect($gapsFor($station))->map(fn ($g) => $shade($g, $lane($station->id))))->values();
            } else {
                // Shade a quarter hour only when no van or bay works then.
                $gapLists = $stations->map($gapsFor);
                $closedSlots = [];
                for ($slot = $dayStart; $slot->lt($dayEnd); $slot = $slot->addMinutes(15)) {
                    $closedSlots[] = [$slot, $gapLists->isNotEmpty() && $gapLists->every(fn ($gaps) => collect($gaps)->contains(fn ($g) => $slot->gte($g[0]) && $slot->lt($g[1])))];
                }
                $runs = [];
                foreach ($closedSlots as [$slot, $isClosed]) {
                    if (! $isClosed) {
                        continue;
                    }
                    $last = array_key_last($runs);
                    if ($last !== null && $runs[$last][1]->eq($slot)) {
                        $runs[$last][1] = $slot->addMinutes(15);
                    } else {
                        $runs[] = [$slot, $slot->addMinutes(15)];
                    }
                }
                $closed = collect($runs)->map(fn ($g) => $shade($g, ['left' => 0, 'width' => 100]))->values();
            }

            return [
                'date' => $day,
                'isToday' => $day->isSameDay($now),
                'events' => $events,
                'blocks' => $blocks,
                'closed' => $closed,
                'nowTop' => $day->isSameDay($now) && $now->between($dayStart, $dayEnd) ? $dayStart->diffInMinutes($now) / 60 * self::HOUR_HEIGHT : null,
                'agenda' => $bookings->filter(fn (Booking $b) => Format::local($b->starts_at)->isSameDay($day))->values(),
                'off' => $timeOff->filter(fn (TimeOff $t) => Format::local($t->starts_at)->lte($day->endOfDay()) && Format::local($t->ends_at)->gte($day))->values(),
            ];
        });

        return [
            'columns' => $columns,
            'hours' => range($startHour, $endHour - 1),
            'hourHeight' => self::HOUR_HEIGHT,
            'stations' => $stations,
            'byStation' => $byStation,
            'allStations' => $allStations,
            'title' => $this->mode === 'week'
                ? $from->format(match (true) {
                    $from->year !== $days->last()->year => 'j M Y', $from->month !== $days->last()->month => 'j M', default => 'j'
                }).' to '.$days->last()->format('j M Y')
                : $anchor->format('l j F Y'),
            'jobCount' => $bookings->where('status', '!=', BookingStatus::PendingPayment)->count(),
            'earn' => Format::money((int) $bookings->where('status', '!=', BookingStatus::PendingPayment)->sum('detailer_share_pence')),
        ];
    }

    /**
     * Side by side where jobs overlap, full width where they don't.
     *
     * @param  Collection<int, array<string, mixed>>  $events  positioned by top and height
     * @return Collection<int, array<string, mixed>>
     */
    private static function spreadOverlaps(Collection $events): Collection
    {
        $events = $events->sortBy('top')->values()->all();
        $placed = [];
        $cluster = [];
        $clusterEnd = -1;
        $laneEnds = [];

        $flush = function () use (&$cluster, &$placed, &$laneEnds) {
            $count = max(1, count($laneEnds));
            foreach ($cluster as [$event, $lane]) {
                $placed[] = [...$event, 'left' => $lane / $count * 100, 'width' => 100 / $count];
            }
            $cluster = [];
            $laneEnds = [];
        };

        foreach ($events as $event) {
            if ($cluster && $event['top'] >= $clusterEnd) {
                $flush();
                $clusterEnd = -1;
            }
            $lane = collect($laneEnds)->search(fn ($end) => $end <= $event['top']);
            $lane = $lane === false ? count($laneEnds) : $lane;
            $laneEnds[$lane] = $event['top'] + $event['height'];
            $cluster[] = [$event, $lane];
            $clusterEnd = max($clusterEnd, $event['top'] + $event['height']);
        }
        $flush();

        return collect($placed);
    }

    /** @return array{0: int, 1: int} first and last hour to draw, covering working hours and every job */
    private function hourRange(Collection $stations, Collection $bookings): array
    {
        $hours = $stations->flatMap->openingHours;
        $start = $hours->isEmpty() ? 8 : (int) $hours->min(fn ($h) => (int) substr($h->opens_at, 0, 2));
        $end = $hours->isEmpty() ? 18 : (int) $hours->max(fn ($h) => (int) ceil(((int) substr($h->closes_at, 0, 2) * 60 + (int) substr($h->closes_at, 3, 2)) / 60));

        foreach ($bookings as $booking) {
            $start = min($start, (int) Format::local($booking->starts_at)->format('G'));
            $endsAt = Format::local($booking->ends_at);
            $end = max($end, (int) $endsAt->format('G') + ($endsAt->minute > 0 ? 1 : 0));
        }

        $start = max(0, min($start, 22));
        $end = min(24, max($end, $start + 2));

        return [$start, $end];
    }
}
