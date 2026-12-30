<?php

namespace App\Filament\Partner\Widgets;

use App\Domain\Accounts\Models\DetailerBusiness;
use App\Filament\Partner\Pages\Payouts;
use App\Filament\Partner\Resources\BusinessDocuments\BusinessDocumentResource;
use App\Filament\Partner\Resources\Services\ServiceResource;
use App\Filament\Partner\Resources\Stations\StationResource;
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
            'links' => [
                'profile' => Filament::getTenantProfileUrl(),
                'insurance' => BusinessDocumentResource::getUrl(),
                'services' => ServiceResource::getUrl(),
                'hours' => StationResource::getUrl(),
                'payouts' => Payouts::getUrl(),
            ],
            'complete' => $readiness->isComplete(),
        ];
    }

    public static function canView(): bool
    {
        return ! (Filament::getTenant()?->readiness()->isComplete() ?? true);
    }
}
