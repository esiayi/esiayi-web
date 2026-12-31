<?php

namespace App\Support;

use Carbon\CarbonImmutable;

/** UK tax-year quarters: 6 April to 5 July, 6 July to 5 October, 6 October to 5 January, 6 January to 5 April. */
final class TaxQuarter
{
    /** "2026-3" is the third quarter of the tax year that starts on 6 April 2026. */
    public static function containing(CarbonImmutable $day): string
    {
        $day = $day->setTimezone(config('app.display_timezone'))->startOfDay();
        $year = $day->lt($day->setDate($day->year, 4, 6)) ? $day->year - 1 : $day->year;

        foreach ([4, 3, 2, 1] as $quarter) {
            if ($day->gte(self::range("{$year}-{$quarter}")[0])) {
                return "{$year}-{$quarter}";
            }
        }

        return "{$year}-1";
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} start inclusive, end exclusive, London time */
    public static function range(string $key): array
    {
        [$year, $quarter] = array_map('intval', explode('-', $key));
        $tz = config('app.display_timezone');
        $start = CarbonImmutable::create($year, 4, 6, 0, 0, 0, $tz)->addMonthsNoOverflow(3 * ($quarter - 1));

        return [$start, $start->addMonthsNoOverflow(3)];
    }

    public static function label(string $key): string
    {
        [$start, $end] = self::range($key);

        return $start->format('j M Y').' to '.$end->subDay()->format('j M Y');
    }

    /** The current quarter and the ones before it, newest first. @return array<string, string> */
    public static function recent(int $count = 8): array
    {
        $key = self::containing(now()->toImmutable());
        $options = [];

        for ($i = 0; $i < $count; $i++) {
            $options[$key] = self::label($key);
            $key = self::containing(self::range($key)[0]->subDay());
        }

        return $options;
    }
}
