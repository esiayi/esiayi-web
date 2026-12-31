<?php

namespace App\Filament\Partner\Widgets;

use Filament\Facades\Filament;
use Filament\Widgets\Widget;

/** The detailer's own booking link: customers they bring in through it count as their clients. */
class OwnBookingLink extends Widget
{
    protected static ?int $sort = 3;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = ['md' => 2, 'lg' => 2];

    protected string $view = 'filament.partner.widgets.own-booking-link';

    public static function canView(): bool
    {
        return PartnerStats::canView();
    }

    protected function getViewData(): array
    {
        $own = (float) config('payments.own_client_fee_percent');
        $new = (float) config('payments.fee_percent');

        return [
            'url' => route('detailers.own-link', Filament::getTenant()),
            'calendarUrl' => Filament::getTenant()->calendarFeedUrl(),
            'ownPercent' => rtrim(rtrim(number_format($own, 2), '0'), '.'),
            'newPercent' => rtrim(rtrim(number_format($new, 2), '0'), '.'),
            'cheaper' => $own < $new,
        ];
    }
}
