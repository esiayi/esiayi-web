<?php

namespace App\Filament\Widgets;

use App\Filament\Support\DashboardMetrics;
use Carbon\CarbonImmutable;
use Filament\Widgets\ChartWidget;

class BookingsChart extends ChartWidget
{
    protected static ?int $sort = 4;

    protected static bool $isLazy = false;

    protected ?string $heading = 'Bookings';

    protected ?string $description = 'Confirmed each day, last 14 days';

    protected int|string|array $columnSpan = ['md' => 2, 'lg' => 2];

    protected ?string $maxHeight = '260px';

    protected function getData(): array
    {
        $metrics = DashboardMetrics::make();
        $bookings = array_values($metrics->bookings());
        $lastIndex = count($bookings) - 1;

        return [
            'datasets' => [[
                'label' => 'Bookings',
                'data' => $bookings,
                'backgroundColor' => collect($bookings)->keys()->map(fn (int $i) => $i === $lastIndex ? '#0a84d6' : 'rgba(10, 132, 214, 0.22)')->all(),
                'hoverBackgroundColor' => '#0a84d6',
                'borderRadius' => 6,
                'borderSkipped' => false,
                'maxBarThickness' => 26,
            ]],
            'labels' => $metrics->days()->map(fn (CarbonImmutable $day) => $day->format('D j'))->all(),
        ];
    }

    protected function getType(): string
    {
        return 'bar';
    }

    protected function getOptions(): array
    {
        return [
            'plugins' => [
                'legend' => ['display' => false],
                'tooltip' => ['backgroundColor' => '#07090c', 'padding' => 10, 'cornerRadius' => 8, 'displayColors' => false],
            ],
            'scales' => [
                'x' => ['grid' => ['display' => false], 'border' => ['display' => false], 'ticks' => ['color' => '#a1a1aa', 'font' => ['size' => 11], 'maxRotation' => 0, 'autoSkipPadding' => 12]],
                'y' => ['beginAtZero' => true, 'border' => ['display' => false], 'grid' => ['color' => 'rgba(10, 12, 16, 0.06)'], 'ticks' => ['precision' => 0, 'color' => '#a1a1aa', 'font' => ['size' => 11], 'maxTicksLimit' => 5]],
            ],
        ];
    }
}
