<?php

namespace App\Support;

use Carbon\CarbonInterface;

/** How money, lengths of time and times read on the customer site. */
final class Format
{
    /** 4550 becomes "£45.50", 6000 becomes "£60". */
    public static function money(?int $pence): string
    {
        if ($pence === null) {
            return '';
        }

        return $pence % 100 === 0 ? '£'.number_format($pence / 100) : '£'.number_format($pence / 100, 2);
    }

    /** 150 becomes "2 h 30 min". */
    public static function duration(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        return trim(($hours ? "{$hours} h " : '').($rest ? "{$rest} min" : ''));
    }

    public static function local(CarbonInterface $time): CarbonInterface
    {
        return $time->copy()->setTimezone(config('app.display_timezone'));
    }

    /** "Tue 2 Mar, 10:00". */
    public static function when(CarbonInterface $time): string
    {
        return self::local($time)->format('D j M, H:i');
    }

    /** One decimal under 10 miles, whole miles above. */
    public static function miles(float $miles): string
    {
        $value = $miles < 10 ? rtrim(rtrim(number_format($miles, 1), '0'), '.') : number_format($miles);

        return $value === '1' ? '1 mile' : "{$value} miles";
    }
}
