<?php

namespace App\Filament\Support;

use BackedEnum;
use Closure;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

/** List tabs that each show one or more statuses, with a count on the ones that need work. */
final class StatusTabs
{
    /**
     * @param  Closure(): Builder  $query
     * @param  array<string, array{0: string, 1: array<int, string|BackedEnum>, 2?: string}>  $tabs  key => [label, statuses, badge colour]
     * @return array<string, Tab>
     */
    public static function make(Closure $query, array $tabs, string $column = 'status'): array
    {
        $made = collect($tabs)->map(function (array $tab) use ($query, $column) {
            [$label, $statuses] = $tab;
            $colour = $tab[2] ?? null;

            return Tab::make($label)
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn($column, $statuses))
                ->when($colour, fn (Tab $t) => $t
                    ->badge(fn () => ($n = $query()->whereIn($column, $statuses)->count()) > 0 ? $n : null)
                    ->badgeColor($colour));
        })->all();

        return [...$made, 'all' => Tab::make('All')];
    }
}
