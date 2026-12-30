@php use App\Support\Format; use App\Domain\Accounts\Enums\ServiceMode; @endphp
<x-layouts::app :title="$postcode ? 'Detailers near '.$postcode : 'Find a detailer'">
    <div class="border-b border-zinc-200 bg-white">
        <div class="mx-auto max-w-6xl px-4 py-6 sm:px-6">
            <x-search-form :categories="$categories" :postcode="$postcode" :selected="$category?->slug" />
        </div>
    </div>

    <div class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
        @if ($problem)
            <p class="text-zinc-700">{{ $problem }}</p>
        @elseif ($outsideLaunch)
            <h1 class="text-xl font-semibold">We're not in {{ Str::before($postcode, ' ') }} yet</h1>
            <p class="mt-2 max-w-xl text-zinc-600">We're starting in {{ collect(config('bookings.launch_areas'))->join(', ', ' and ') }} postcodes. Leave your email and we'll tell you when you can book near you.</p>
            <form method="POST" action="{{ route('waitlist') }}" class="mt-6 flex max-w-md flex-col gap-3 sm:flex-row">
                @csrf
                <input type="hidden" name="postcode" value="{{ $postcode }}">
                <label for="waitlist-email" class="sr-only">Email</label>
                <input id="waitlist-email" type="email" name="email" required autocomplete="email" placeholder="you@example.com" class="input">
                <button class="btn btn-primary shrink-0">Tell me</button>
            </form>
        @elseif ($results === null)
            <p class="text-zinc-700">Enter your postcode to see who covers your area.</p>
        @elseif ($results->isEmpty())
            <h1 class="text-xl font-semibold">No detailers near {{ $postcode }} yet</h1>
            <p class="mt-2 text-zinc-600">We're adding detailers every week. Try a nearby postcode{{ $category ? ' or any service' : '' }}.</p>
        @else
            <h1 class="text-xl font-semibold">
                {{ $results->total() }} {{ Str::plural('detailer', $results->total()) }} near {{ $postcode }}{{ $category ? ' for '.Str::lower($category->name) : '' }}
            </h1>

            <ul class="mt-6 grid gap-4 md:grid-cols-2">
                @foreach ($results as $business)
                    @php
                        $comesToYou = $business->service_mode->coversMobile() && $business->distance_miles <= $business->coverage_miles;
                        $hasUnit = $business->service_mode->coversUnit() && $business->distance_miles <= config('bookings.unit_search_radius_miles');
                    @endphp
                    <li>
                        <a href="{{ route('detailers.show', $business) }}" class="card block h-full p-5 transition-shadow hover:shadow-md">
                            <div class="flex items-start justify-between gap-4">
                                <div>
                                    <h2 class="font-semibold">{{ $business->name }}</h2>
                                    <p class="mt-0.5 text-sm text-zinc-600">{{ $business->review_count ? number_format($business->rating, 1).' ★ ('.$business->review_count.')' : 'New on ESIAYI' }}</p>
                                </div>
                                @if ($business->from_pence)
                                    <p class="shrink-0 text-sm text-zinc-600">from <span class="font-semibold text-zinc-900">{{ Format::money($business->from_pence) }}</span></p>
                                @endif
                            </div>
                            <div class="mt-2 flex flex-wrap gap-2 text-xs font-medium">
                                @if ($comesToYou)
                                    <span class="rounded-full bg-sky-50 px-2.5 py-1 text-brand-ink">Comes to you</span>
                                @endif
                                @if ($hasUnit)
                                    <span class="rounded-full bg-zinc-100 px-2.5 py-1 text-zinc-700">Unit {{ Format::miles($business->distance_miles) }} away</span>
                                @endif
                            </div>
                            @if ($business->about)
                                <p class="mt-3 line-clamp-2 text-sm text-zinc-600">{{ $business->about }}</p>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>

            <div class="mt-8">{{ $results->links() }}</div>
        @endif
    </div>
</x-layouts::app>
