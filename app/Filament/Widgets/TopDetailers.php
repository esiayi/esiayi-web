<?php

namespace App\Filament\Widgets;

use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Filament\Resources\DetailerBusinesses\DetailerBusinessResource;
use Filament\Widgets\Widget;

class TopDetailers extends Widget
{
    protected static ?int $sort = 5;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = ['md' => 2, 'lg' => 1];

    protected string $view = 'filament.widgets.top-detailers';

    protected function getViewData(): array
    {
        $since = now()->subDays(30);
        $done = [BookingStatus::Confirmed, BookingStatus::InProgress, BookingStatus::Completed, BookingStatus::PaidOut];

        $detailers = DetailerBusiness::query()
            ->withCount(['bookings as jobs' => fn ($q) => $q->whereIn('status', $done)->where('starts_at', '>=', $since)])
            ->withSum(['bookings as sales' => fn ($q) => $q->whereIn('status', $done)->where('starts_at', '>=', $since)], 'total_pence')
            ->withAvg(['reviews as rating' => fn ($q) => $q->visible()], 'rating')
            ->orderByDesc('sales')
            ->orderByDesc('jobs')
            ->limit(5)
            ->get()
            ->filter(fn (DetailerBusiness $d) => $d->jobs > 0);

        return [
            'detailers' => $detailers,
            'max' => max(1, (int) $detailers->max('sales')),
            'urlFor' => fn (DetailerBusiness $d) => DetailerBusinessResource::getUrl('view', ['record' => $d]),
        ];
    }
}
