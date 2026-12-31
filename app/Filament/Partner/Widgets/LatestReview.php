<?php

namespace App\Filament\Partner\Widgets;

use Filament\Facades\Filament;
use Filament\Widgets\Widget;

class LatestReview extends Widget
{
    protected static ?int $sort = 4;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = ['md' => 2, 'lg' => 1];

    protected string $view = 'filament.partner.widgets.latest-review';

    public static function canView(): bool
    {
        return PartnerStats::canView();
    }

    protected function getViewData(): array
    {
        $reviews = Filament::getTenant()->reviews()->visible();

        return [
            'count' => (clone $reviews)->count(),
            'average' => (clone $reviews)->avg('rating'),
            'latest' => (clone $reviews)->with('customer')->latest()->first(),
        ];
    }
}
