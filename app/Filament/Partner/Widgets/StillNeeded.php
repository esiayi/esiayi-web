<?php

namespace App\Filament\Partner\Widgets;

use App\Domain\Accounts\Models\DetailerBusiness;
use Filament\Facades\Filament;
use Filament\Widgets\Widget;

/** Details the law needs from a detailer that don't stop them taking bookings today. */
class StillNeeded extends Widget
{
    protected static ?int $sort = -1;

    protected static bool $isLazy = false;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.partner.widgets.still-needed';

    protected function getViewData(): array
    {
        return ['items' => self::items(Filament::getTenant()), 'profileUrl' => Filament::getTenantProfileUrl()];
    }

    public static function canView(): bool
    {
        $business = Filament::getTenant();

        return $business !== null && self::items($business) !== [];
    }

    /** @return list<string> */
    private static function items(DetailerBusiness $business): array
    {
        $items = [];

        if ($missing = $business->missingTaxDetails()) {
            $items[] = 'Add your details for HMRC reporting by 31 December: '.implode(', ', $missing).'.';
        }

        if ($business->service_mode->coversMobile() && ! $business->no_run_off_confirmed_at) {
            $items[] = 'Confirm no detergent goes into street drains on your jobs.';
        }

        return $items;
    }
}
