<?php

namespace App\Filament\Widgets;

use App\Domain\Bookings\Models\Booking;
use Filament\Widgets\ChartWidget;

class BookingsChart extends ChartWidget
{
    protected static ?int $sort = 2;

    protected ?string $heading = 'Bookings, last 14 days';

    protected int|string|array $columnSpan = 'full';

    protected ?string $maxHeight = '240px';

    protected function getData(): array
    {
        $days = collect(range(13, 0))->map(fn ($d) => now()->subDays($d));

        return [
            'datasets' => [[
                'label' => 'Bookings',
                'data' => $days->map(fn ($day) => Booking::whereBetween('confirmed_at', [$day->copy()->startOfDay(), $day->copy()->endOfDay()])->count())->all(),
            ]],
            'labels' => $days->map(fn ($day) => $day->setTimezone(config('app.display_timezone'))->format('D j'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => ['legend' => ['display' => false]],
            'scales' => ['y' => ['beginAtZero' => true, 'ticks' => ['precision' => 0]]],
        ];
    }
}
