<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Support\DashboardMetrics;
use Filament\Widgets\Widget;

class TodaysJobs extends Widget
{
    protected static ?int $sort = 2;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = ['md' => 2, 'lg' => 2];

    protected ?string $pollingInterval = '60s';

    protected string $view = 'filament.widgets.todays-jobs';

    protected function getViewData(): array
    {
        $metrics = DashboardMetrics::make();

        return [
            'jobs' => $metrics->todaysJobs(),
            'next' => $metrics->nextJob(),
            'allUrl' => BookingResource::getUrl('index', ['tab' => 'today']),
        ];
    }
}
