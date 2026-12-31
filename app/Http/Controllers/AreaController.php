<?php

namespace App\Http\Controllers;

use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Catalogue\Models\ServiceCategory;
use App\Domain\Search\AreaPages;
use App\Domain\Search\FindDetailers;
use App\Support\Postcodes;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AreaController
{
    public function show(string $district, FindDetailers $find): View|Response
    {
        $district = strtoupper($district);
        abort_unless(in_array($district, config('seo.districts'), true), 404);

        try {
            $where = Postcodes::locateDistrict($district);
        } catch (ConnectionException|RequestException) {
            abort(503);
        }

        abort_if($where === null, 404);

        $results = $find($where['latitude'], $where['longitude'], perPage: 12, sort: 'rating');
        $ids = $results->getCollection()->pluck('id');

        // The cheapest live price per kind of service among the detailers who cover this district.
        $prices = DB::table('service_prices')
            ->join('services', 'services.id', '=', 'service_prices.service_id')
            ->whereIn('services.detailer_business_id', $ids)
            ->where('services.is_active', true)
            ->groupBy('services.service_category_id')
            ->selectRaw('services.service_category_id as category_id, min(service_prices.price_pence) as from_pence')
            ->pluck('from_pence', 'category_id');

        return view('areas.show', [
            'district' => $district,
            'borough' => $where['borough'],
            'results' => $results,
            'categories' => ServiceCategory::whereIn('id', $prices->keys())->orderBy('sort')->get(),
            'prices' => $prices,
            // A district with nobody covering it is shown to people, but kept out of search engines.
            'indexable' => $results->total() >= config('seo.min_detailers'),
        ]);
    }

    public function sitemap(AreaPages $areas): Response
    {
        $urls = collect([route('home'), route('legal.terms'), route('legal.privacy')])
            ->merge(DetailerBusiness::bookable()->pluck('slug')->map(fn (string $slug) => route('detailers.show', $slug)))
            ->merge(collect(array_keys($areas->live()))->map(fn (string $d) => route('areas.show', strtolower($d))));

        return response()->view('areas.sitemap', ['urls' => $urls], 200)->header('Content-Type', 'application/xml');
    }

    public function robots(): Response
    {
        return response("User-agent: *\nDisallow: /admin\nDisallow: /partner\nDisallow: /account\nDisallow: /bookings\n\nSitemap: ".route('sitemap')."\n", 200, ['Content-Type' => 'text/plain']);
    }
}
