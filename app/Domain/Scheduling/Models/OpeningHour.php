<?php

namespace App\Domain\Scheduling\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One block of working time on the given ISO weekdays (1 = Monday, 7 = Sunday). */
#[Fillable(['days', 'opens_at', 'closes_at'])]
class OpeningHour extends Model
{
    public const WEEKDAYS = [1 => 'Mon', 2 => 'Tue', 3 => 'Wed', 4 => 'Thu', 5 => 'Fri', 6 => 'Sat', 7 => 'Sun'];

    protected function casts(): array
    {
        return ['days' => 'array'];
    }

    /** "Mon–Fri 09:00–17:00", "Sat, Sun 10:00–14:00". */
    public function summary(): string
    {
        $days = collect($this->days)->map(fn ($d) => (int) $d)->sort()->values();
        $runs = [];
        foreach ($days as $day) {
            $last = array_key_last($runs);
            if ($last !== null && end($runs[$last]) === $day - 1) {
                $runs[$last][] = $day;
            } else {
                $runs[] = [$day];
            }
        }

        $label = collect($runs)->map(fn ($run) => count($run) > 2
            ? self::WEEKDAYS[$run[0]].'–'.self::WEEKDAYS[end($run)]
            : collect($run)->map(fn ($d) => self::WEEKDAYS[$d])->join(', '))->join(', ');

        return $label.' '.substr($this->opens_at, 0, 5).'–'.substr($this->closes_at, 0, 5);
    }

    /** @return BelongsTo<Station, $this> */
    public function station(): BelongsTo
    {
        return $this->belongsTo(Station::class);
    }
}
