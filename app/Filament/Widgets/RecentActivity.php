<?php

namespace App\Filament\Widgets;

use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Models\BookingEvent;
use Filament\Widgets\Widget;

class RecentActivity extends Widget
{
    protected static ?int $sort = 6;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected ?string $pollingInterval = '30s';

    protected string $view = 'filament.widgets.recent-activity';

    protected function getViewData(): array
    {
        return [
            'events' => BookingEvent::query()
                ->with(['booking.business', 'booking.customer', 'actor'])
                ->whereHas('booking')
                ->whereNotIn('to_status', [BookingStatus::PendingPayment, BookingStatus::Expired])
                ->latest('id')
                ->limit(8)
                ->get(),
        ];
    }
}
