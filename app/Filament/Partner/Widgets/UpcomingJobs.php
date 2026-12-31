<?php

namespace App\Filament\Partner\Widgets;

use App\Domain\Bookings\Enums\BookingStatus;
use App\Filament\Partner\Resources\Bookings\BookingResource;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;

class UpcomingJobs extends Widget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = ['md' => 2, 'lg' => 2];

    protected string $view = 'filament.partner.widgets.upcoming-jobs';

    public static function canView(): bool
    {
        return PartnerStats::canView();
    }

    protected function getViewData(): array
    {
        return [
            'jobs' => Filament::getTenant()->bookings()
                ->with(['customer', 'service.parent', 'station', 'topUps'])
                ->whereIn('status', [BookingStatus::Confirmed, BookingStatus::InProgress])
                ->where('ends_at', '>=', now())
                ->orderBy('starts_at')
                ->limit(6)
                ->get(),
            'allUrl' => BookingResource::getUrl(),
        ];
    }
}
