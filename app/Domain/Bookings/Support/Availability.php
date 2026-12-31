<?php

namespace App\Domain\Bookings\Support;

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Scheduling\Enums\StationKind;
use App\Domain\Scheduling\Models\Station;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Start times a business can offer for a job: each van or bay's weekly hours, minus time off,
 * minus live bookings and the travel time after each one. The database constraint is still the guarantee.
 */
final class Availability
{
    /** @var Collection<int, Station> */
    private Collection $stations;

    private string $timezone;

    private function __construct(private DetailerBusiness $business, ServiceMode $mode)
    {
        $this->timezone = config('app.display_timezone');
        $this->stations = $business->stations()
            ->where('is_active', true)
            ->where('kind', StationKind::forMode($mode))
            ->with('openingHours')
            ->orderBy('id')
            ->get();
    }

    public static function for(DetailerBusiness $business, ServiceMode $mode): self
    {
        return new self($business, $mode);
    }

    /**
     * Start times on one local day, earliest first, each with the stations free for the whole job in preference order.
     *
     * @return array<string, list<int>> UTC ISO 8601 start => station ids
     */
    public function on(string $date, int $minutes): array
    {
        return $this->between($date, $date, $minutes)[$date] ?? [];
    }

    /**
     * @return array<string, array<string, list<int>>> local date => (UTC ISO 8601 start => station ids)
     */
    public function between(string $firstDate, string $lastDate, int $minutes): array
    {
        $first = CarbonImmutable::parse($firstDate, $this->timezone)->startOfDay();
        $last = min(
            CarbonImmutable::parse($lastDate, $this->timezone)->startOfDay(),
            CarbonImmutable::now($this->timezone)->startOfDay()->addDays($this->business->max_days_ahead ?? config('bookings.max_days_ahead')),
        );

        if ($this->stations->isEmpty() || $last->lessThan($first)) {
            return [];
        }

        // A day either side, so travel buffers that cross midnight still count.
        $rangeFrom = $first->subDay()->utc();
        $rangeTo = $last->addDays(2)->utc();
        $stationIds = $this->stations->modelKeys();

        $busy = Booking::query()
            ->whereIn('station_id', $stationIds)
            ->blocking()
            ->where('starts_at', '<', $rangeTo)
            ->where('blocked_until', '>', $rangeFrom)
            ->get(['station_id', 'starts_at', 'blocked_until'])
            ->groupBy('station_id');

        $timeOff = $this->business->timeOff()
            ->where('starts_at', '<', $rangeTo)
            ->where('ends_at', '>', $rangeFrom)
            ->get(['station_id', 'starts_at', 'ends_at']);

        $step = config('bookings.slot_step_minutes');
        $earliest = CarbonImmutable::now()->addMinutes($this->business->min_notice_minutes ?? config('bookings.min_notice_minutes'));
        $result = [];

        for ($day = $first; $day->lessThanOrEqualTo($last); $day = $day->addDay()) {
            $date = $day->toDateString();
            $starts = [];

            foreach ($this->stations as $station) {
                $stationBusy = $busy->get($station->id, collect());
                $stationOff = $timeOff->filter(fn ($off) => $off->station_id === null || (int) $off->station_id === $station->id);

                foreach ($station->openingHours as $hours) {
                    if (! in_array($day->isoWeekday(), array_map('intval', $hours->days), true)) {
                        continue;
                    }

                    $opens = CarbonImmutable::parse("{$date} {$hours->opens_at}", $this->timezone);
                    $closes = CarbonImmutable::parse("{$date} {$hours->closes_at}", $this->timezone);
                    $offset = ($step - ($opens->hour * 60 + $opens->minute) % $step) % $step;

                    for ($start = $opens->addMinutes($offset); $start->addMinutes($minutes)->lessThanOrEqualTo($closes); $start = $start->addMinutes($step)) {
                        if ($start->lessThan($earliest)) {
                            continue;
                        }

                        $end = $start->addMinutes($minutes);
                        $blockedUntil = $end->addMinutes($station->travel_buffer_min);

                        $clashesWithTimeOff = $stationOff->contains(fn ($off) => $start->lessThan($off->ends_at) && $off->starts_at->lessThan($end));
                        $clashesWithBooking = $stationBusy->contains(fn ($b) => $start->lessThan($b->blocked_until) && $b->starts_at->lessThan($blockedUntil));

                        if ($clashesWithTimeOff || $clashesWithBooking) {
                            continue;
                        }

                        $key = $start->utc()->toIso8601ZuluString();
                        $starts[$key] ??= [];
                        if (! in_array($station->id, $starts[$key], true)) {
                            $starts[$key][] = $station->id;
                        }
                    }
                }
            }

            ksort($starts);
            $result[$date] = $starts;
        }

        return $result;
    }

    /** @return list<int> Stations free for a job of $minutes starting at $start, in preference order. */
    public function stationsFreeAt(CarbonImmutable $start, int $minutes): array
    {
        $date = $start->setTimezone($this->timezone)->toDateString();

        return $this->on($date, $minutes)[$start->utc()->toIso8601ZuluString()] ?? [];
    }
}
