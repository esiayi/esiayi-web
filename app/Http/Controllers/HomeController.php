<?php

namespace App\Http\Controllers;

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Catalogue\Models\ServiceCategory;
use App\Domain\Reviews\Models\Review;
use App\Domain\Search\NextFreeTime;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** Everything on the home page is live: no number here is written by hand. */
class HomeController
{
    public function __invoke(NextFreeTime $nextFree): View
    {
        $stats = Cache::remember('home:stats', now()->addMinutes(10), fn () => [
            'rating' => Review::visible()->avg('rating'),
            'reviews' => Review::visible()->count(),
            'detailers' => DetailerBusiness::bookable()->count(),
            'jobs' => Booking::whereIn('status', [BookingStatus::Completed, BookingStatus::PaidOut])->count(),
        ]);

        // The lowest live price for each type of service, from detailers customers can book.
        $fromPrices = DB::table('service_prices')
            ->join('services', 'services.id', '=', 'service_prices.service_id')
            ->whereIn('services.detailer_business_id', DetailerBusiness::bookable()->select('id'))
            ->where('services.is_active', true)
            ->groupBy('services.service_category_id')
            ->selectRaw('services.service_category_id as category_id, min(service_prices.price_pence) as from_pence')
            ->pluck('from_pence', 'category_id');

        $featured = DetailerBusiness::bookable()
            ->withAvg(['reviews as rating' => fn ($q) => $q->whereNull('hidden_at')], 'rating')
            ->withCount(['reviews as review_count' => fn ($q) => $q->whereNull('hidden_at')])
            ->withMin(['services as from_pence' => fn ($q) => $q->where('services.is_active', true)->join('service_prices', 'service_prices.service_id', '=', 'services.id')], 'service_prices.price_pence')
            ->orderByRaw('rating DESC NULLS LAST')
            ->orderByDesc('review_count')
            ->limit(3)
            ->get();

        $spotlight = $featured->first();

        return view('home', [
            'categories' => ServiceCategory::active()->orderBy('sort')->get(),
            'fromPrices' => $fromPrices,
            'stats' => $stats,
            'featured' => $featured,
            'spotlight' => $spotlight,
            'spotlightFree' => $spotlight ? $nextFree($spotlight, $spotlight->service_mode->coversMobile() ? ServiceMode::Mobile : ServiceMode::Unit) : null,
            'reviews' => Review::visible()->whereNotNull('comment')->with(['customer', 'business'])->latest()->limit(3)->get(),
        ]);
    }
}
