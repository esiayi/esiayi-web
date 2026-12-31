<?php

namespace App\Filament\Widgets;

use App\Filament\Support\DashboardMetrics;
use App\Support\Format;
use Filament\Widgets\Widget;

class MarketplaceStats extends Widget
{
    protected static ?int $sort = 1;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected ?string $pollingInterval = '60s';

    protected string $view = 'filament.widgets.marketplace-stats';

    protected function getViewData(): array
    {
        $metrics = DashboardMetrics::make();

        $card = function (string $label, string $hint, array $series, bool $money, string $colour) {
            $week = DashboardMetrics::week($series);

            return [
                'label' => $label,
                'hint' => $hint,
                'value' => $money ? Format::money($week['now']) : number_format($week['now']),
                'change' => $week['change'],
                'isNew' => $week['before'] === 0 && $week['now'] > 0,
                'series' => array_values($series),
                'colour' => $colour,
            ];
        };

        return [
            'cards' => [
                $card('Takings', 'Paid by customers, less refunds, last 7 days', $metrics->takings(), true, '#0a84d6'),
                $card('ESIAYI earned', 'Fees kept plus courtesy car hire, last 7 days', $metrics->earned(), true, '#7c3aed'),
                $card('Bookings', 'Confirmed in the last 7 days', $metrics->bookings(), false, '#059669'),
            ],
            'live' => $metrics->liveDetailers(),
        ];
    }
}
