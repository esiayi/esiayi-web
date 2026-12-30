<?php

namespace App\Domain\Search;

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Accounts\Models\DetailerBusiness;
use App\Support\Postcodes;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Query\Builder as QueryBuilder;

/**
 * Bookable detailers for a customer's location: mobile ones whose travel area covers it,
 * and ones with a unit within driving distance. Closest first.
 */
final class FindDetailers
{
    public const SORTS = ['distance' => 'Closest', 'rating' => 'Top rated', 'price' => 'Lowest price'];

    /** @param 'mobile'|'unit'|null $where */
    public function __invoke(float $latitude, float $longitude, ?int $categoryId = null, int $perPage = 20, string $sort = 'distance', ?string $where = null): LengthAwarePaginator
    {
        $distance = Postcodes::milesSql('detailer_businesses.latitude', 'detailer_businesses.longitude');
        $bindings = [$latitude, $latitude, $longitude];
        $unitRadius = config('bookings.unit_search_radius_miles');

        $offers = fn (array $modes) => fn (Builder $q) => $q
            ->where('is_active', true)
            ->whereIn('mode', $modes)
            ->when($categoryId, fn (Builder $q) => $q->where('service_category_id', $categoryId))
            ->has('prices');

        $comesToYou = fn (Builder $q) => $q
            ->whereIn('service_mode', [ServiceMode::Mobile, ServiceMode::Both])
            ->whereRaw("({$distance}) <= coverage_miles", $bindings)
            ->whereHas('services', $offers([ServiceMode::Mobile, ServiceMode::Both]));

        $unitNearby = fn (Builder $q) => $q
            ->whereIn('service_mode', [ServiceMode::Unit, ServiceMode::Both])
            ->whereRaw("({$distance}) <= ?", [...$bindings, $unitRadius])
            ->whereHas('services', $offers([ServiceMode::Unit, ServiceMode::Both]));

        return DetailerBusiness::query()
            ->bookable()
            ->where(fn (Builder $q) => match ($where) {
                'mobile' => $q->where($comesToYou),
                'unit' => $q->where($unitNearby),
                default => $q->where($comesToYou)->orWhere($unitNearby),
            })
            ->select('detailer_businesses.*')
            ->selectRaw("({$distance}) as distance_miles", $bindings)
            ->selectSub(fn (QueryBuilder $q) => $q
                ->from('service_prices')
                ->join('services', 'services.id', '=', 'service_prices.service_id')
                ->whereColumn('services.detailer_business_id', 'detailer_businesses.id')
                ->where('services.is_active', true)
                ->when($categoryId, fn ($q) => $q->where('services.service_category_id', $categoryId))
                ->selectRaw('min(service_prices.price_pence)'), 'from_pence')
            ->withAvg(['reviews as rating' => fn (Builder $q) => $q->whereNull('hidden_at')], 'rating')
            ->withCount(['reviews as review_count' => fn (Builder $q) => $q->whereNull('hidden_at')])
            ->when($sort === 'rating', fn ($q) => $q->orderByRaw('rating DESC NULLS LAST')->orderByDesc('review_count'))
            ->when($sort === 'price', fn ($q) => $q->orderBy('from_pence'))
            ->orderBy('distance_miles')
            ->orderBy('detailer_businesses.id')
            ->paginate($perPage)
            ->withQueryString();
    }
}
