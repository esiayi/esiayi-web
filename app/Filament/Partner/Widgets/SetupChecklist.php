<?php

namespace App\Filament\Partner\Widgets;

use App\Domain\Accounts\Models\DetailerBusiness;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;

class SetupChecklist extends Widget
{
    protected static ?int $sort = -1;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.partner.widgets.setup-checklist';

    protected function getViewData(): array
    {
        /** @var DetailerBusiness $business */
        $business = Filament::getTenant();
        $readiness = $business->readiness();

        return [
            'business' => $business,
            'checks' => $readiness->checks,
            'complete' => $readiness->isComplete(),
        ];
    }

    public static function canView(): bool
    {
        return ! (Filament::getTenant()?->readiness()->isComplete() ?? true);
    }
}
