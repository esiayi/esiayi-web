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
                                <h2 class="font-semibold">{{ $business->name }}</h2>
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
