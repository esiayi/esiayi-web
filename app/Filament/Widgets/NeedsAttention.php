<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Bookings\BookingResource;
use App\Filament\Resources\DetailerBusinesses\DetailerBusinessResource;
use App\Filament\Resources\DriverChecks\DriverCheckResource;
use App\Filament\Resources\Issues\IssueResource;
use App\Filament\Support\DashboardMetrics;
use Filament\Widgets\Widget;

class NeedsAttention extends Widget
{
    protected static ?int $sort = 3;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = ['md' => 2, 'lg' => 1];

    protected ?string $pollingInterval = '60s';

    protected string $view = 'filament.widgets.needs-attention';

    protected function getViewData(): array
    {
        $counts = DashboardMetrics::make()->attention();

        $items = collect([
            ['count' => $counts['problems'], 'title' => 'Problems reported', 'hint' => 'Payouts are held until you decide', 'icon' => 'heroicon-o-exclamation-triangle', 'tone' => 'rose', 'url' => IssueResource::getUrl()],
            ['count' => $counts['detailers'], 'title' => 'Detailers to approve', 'hint' => 'Check documents and insurance', 'icon' => 'heroicon-o-building-storefront', 'tone' => 'amber', 'url' => DetailerBusinessResource::getUrl('index', ['tab' => 'waiting'])],
            ['count' => $counts['driver_checks'], 'title' => 'Driver checks', 'hint' => 'Licences waiting for a decision', 'icon' => 'heroicon-o-identification', 'tone' => 'amber', 'url' => DriverCheckResource::getUrl()],
            ['count' => $counts['documents'], 'title' => 'Insurance expiring', 'hint' => 'Within the next 30 days', 'icon' => 'heroicon-o-shield-exclamation', 'tone' => 'sky', 'url' => DetailerBusinessResource::getUrl()],
            ['count' => $counts['top_ups'], 'title' => 'Bigger car payments', 'hint' => 'Customers yet to pay the difference', 'icon' => 'heroicon-o-arrows-pointing-out', 'tone' => 'sky', 'url' => BookingResource::getUrl()],
        ]);

        return [
            'items' => $items->filter(fn (array $item) => $item['count'] > 0)->values(),
            'total' => $items->sum('count'),
        ];
    }
}
