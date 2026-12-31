<?php

namespace App\Filament\Widgets;

use App\Domain\Bookings\Enums\BookingStatus;
use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\DetailerBusinesses\DetailerBusinessResource;
use App\Filament\Resources\Issues\IssueResource;
use App\Filament\Support\DashboardMetrics;
use App\Support\Format;
use Filament\Widgets\Widget;

class OpsHero extends Widget
{
    protected static ?int $sort = 0;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.ops-hero';

    protected function getViewData(): array
    {
        $metrics = DashboardMetrics::make();
        $now = now(config('app.display_timezone'));
        $jobs = $metrics->todaysJobs();
        $attention = $metrics->attention();
        $week = DashboardMetrics::week($metrics->takings());

        return [
            'date' => $now->format('l j F'),
            'greeting' => match (true) {
                $now->hour < 12 => 'Good morning',
                $now->hour < 18 => 'Good afternoon',
                default => 'Good evening',
            },
            'name' => str(auth()->user()?->name)->before(' ')->toString(),
            'jobsToday' => $jobs->count(),
            'inProgress' => $jobs->where('status', BookingStatus::InProgress)->count(),
            'takenThisWeek' => Format::money($week['now']),
            'tiles' => [
                ['label' => 'Detailers live', 'value' => $metrics->liveDetailers(), 'url' => DetailerBusinessResource::getUrl()],
                ['label' => 'Owed to detailers', 'value' => Format::money($metrics->owedToDetailers()), 'url' => BookingResource::getUrl()],
                ['label' => 'Open problems', 'value' => $attention['problems'], 'url' => IssueResource::getUrl(), 'alert' => $attention['problems'] > 0],
            ],
            'todayUrl' => BookingResource::getUrl('index', ['tab' => 'today']),
            'reviewUrl' => $attention['detailers'] > 0 ? DetailerBusinessResource::getUrl('index', ['tab' => 'waiting']) : null,
            'reviewCount' => $attention['detailers'],
        ];
    }
}
