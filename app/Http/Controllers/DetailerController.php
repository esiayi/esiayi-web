<?php

namespace App\Http\Controllers;

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Search\NextFreeTime;
use App\Support\Postcodes;
use Illuminate\View\View;

class DetailerController
{
    public function show(DetailerBusiness $business, NextFreeTime $nextFree): View
    {
        abort_unless($business->isBookable(), 404);

        $business->load([
            'services' => fn ($q) => $q->whereNull('parent_service_id')->where('is_active', true)->has('prices')->orderBy('name')->with([
                'category', 'prices', 'addOns' => fn ($q) => $q->where('add_ons.is_active', true),
                'levels' => fn ($q) => $q->where('is_active', true)->has('prices')->with('prices'),
            ]),
        ]);

        $reviews = $business->reviews()->visible();
        $location = session('search.location');

        return view('detailers.show', [
            'business' => $business,
            'size' => $size = auth()->user()?->vehicles()->latest('id')->first()?->size_class,
            'nextFree' => $nextFree($business, $business->service_mode->coversMobile() ? ServiceMode::Mobile : ServiceMode::Unit, $size),
            'ratingCounts' => (clone $reviews)->selectRaw('rating, count(*) as n')->groupBy('rating')->pluck('n', 'rating')->all(),
            'rating' => (clone $reviews)->avg('rating'),
            'reviewCount' => (clone $reviews)->count(),
            'reviews' => (clone $reviews)->with('customer')->latest()->limit(10)->get(),
            'distance' => $location ? Postcodes::milesBetween($business->latitude, $business->longitude, $location['latitude'], $location['longitude']) : null,
        ]);
    }
}
