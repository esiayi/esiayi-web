<?php

namespace App\Domain\Search;

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Bookings\Support\Availability;
use App\Domain\Catalogue\Enums\SizeClass;
use Carbon\CarbonImmutable;

/** The earliest time a detailer could start their quickest job, for search results and their page. */
final class NextFreeTime
{
    public function __invoke(DetailerBusiness $business, ServiceMode $mode, ?SizeClass $size = null, int $days = 14): ?CarbonImmutable
    {
        $minutes = $business->services()
            ->where('is_active', true)
            ->whereIn('mode', [$mode, ServiceMode::Both])
            ->join('service_prices', 'service_prices.service_id', '=', 'services.id')
            ->when($size, fn ($q) => $q->where('service_prices.size_class', $size))
            ->min('service_prices.duration_min');

        if ($minutes === null) {
            return null;
        }

        $tz = config('app.display_timezone');
        $first = CarbonImmutable::now($tz)->toDateString();
        $last = CarbonImmutable::now($tz)->addDays($days - 1)->toDateString();

        foreach (Availability::for($business, $mode)->between($first, $last, (int) $minutes) as $starts) {
            if ($starts !== []) {
                return CarbonImmutable::parse(array_key_first($starts));
            }
        }

        return null;
    }
}
