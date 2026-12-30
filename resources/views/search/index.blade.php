@php use App\Support\Format; use App\Domain\Search\FindDetailers; @endphp
<x-layouts::app :title="$postcode ? 'Detailers near '.$postcode : 'Find a detailer'" :header-search="false">
    <div class="border-b border-zinc-200" x-data="{ editing: {{ $postcode ? 'false' : 'true' }} }">
        <div class="container-page py-4 sm:py-5">
            <button type="button" x-show="! editing" x-on:click="editing = true" class="flex w-full items-center gap-3 rounded-full border border-zinc-300 px-4 py-2.5 text-left shadow-sm sm:hidden">
                <x-heroicon-m-magnifying-glass class="size-5 shrink-0" aria-hidden="true" />
                <span class="min-w-0"><span class="block truncate text-sm font-semibold">{{ $postcode ?: 'Where?' }}</span><span class="block truncate text-xs text-zinc-500">{{ $category?->name ?? 'Any service' }}</span></span>
            </button>
            <div :class="editing ? '' : 'max-sm:hidden'">
                <x-search-form :categories="$categories" :postcode="$postcode" :selected="$category?->slug" size="sm" />
            </div>
        </div>
    </div>

    <div class="container-page py-8">
        @if ($problem)
            <div class="mx-auto max-w-md py-16 text-center">
                <x-heroicon-o-map-pin class="mx-auto size-10 text-zinc-400" aria-hidden="true" />
                <p class="mt-4 text-lg font-semibold">{{ $problem }}</p>
            </div>
        @elseif ($outsideLaunch)
            <div class="mx-auto max-w-lg py-16 text-center">
                <x-heroicon-o-map class="mx-auto size-10 text-zinc-400" aria-hidden="true" />
                <h1 class="mt-4 text-2xl font-semibold tracking-tight">We're not in {{ Str::before($postcode, ' ') }} yet</h1>
                <p class="mt-2 text-zinc-600">We're starting in {{ collect(config('bookings.launch_areas'))->join(', ', ' and ') }} postcodes. Leave your email and we'll tell you when you can book near you.</p>
                <form method="POST" action="{{ route('waitlist') }}" class="mx-auto mt-6 flex max-w-sm gap-2">
                    @csrf
                    <input type="hidden" name="postcode" value="{{ $postcode }}">
                    <label for="waitlist-email" class="sr-only">Email</label>
                    <input id="waitlist-email" type="email" name="email" required autocomplete="email" placeholder="you@example.com" class="input">
                    <button class="btn btn-primary">Tell me</button>
                </form>
            </div>
        @elseif ($results === null)
            <div class="mx-auto max-w-md py-16 text-center">
                <x-heroicon-o-magnifying-glass class="mx-auto size-10 text-zinc-400" aria-hidden="true" />
                <p class="mt-4 text-lg font-semibold">Enter your postcode to see who covers your area.</p>
            </div>
        @else
            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                <div>
                    <h1 class="text-2xl font-semibold tracking-tight">
                        {{ $results->total() }} {{ Str::plural('detailer', $results->total()) }} near {{ $postcode }}
                    </h1>
                    <p class="mt-1 text-zinc-600">{{ $category ? $category->name : 'All services' }}</p>
                </div>
                <div class="flex flex-wrap gap-2" aria-label="Filter and sort">
                    @foreach ([null => 'Anywhere', 'mobile' => 'Comes to me', 'unit' => 'At their unit'] as $value => $label)
                        <a href="{{ request()->fullUrlWithQuery(['where' => $value ?: null, 'page' => null]) }}" class="chip {{ $where === ($value ?: null) ? 'chip-on' : '' }}">{{ $label }}</a>
                    @endforeach
                    <span class="mx-1 hidden w-px bg-zinc-200 sm:block" aria-hidden="true"></span>
                    @foreach (FindDetailers::SORTS as $value => $label)
                        <a href="{{ request()->fullUrlWithQuery(['sort' => $value === 'distance' ? null : $value, 'page' => null]) }}" class="chip {{ $sort === $value ? 'chip-on' : '' }}">{{ $label }}</a>
                    @endforeach
                </div>
            </div>

            @if ($results->isEmpty())
                <div class="mx-auto max-w-md py-16 text-center">
                    <x-heroicon-o-face-frown class="mx-auto size-10 text-zinc-400" aria-hidden="true" />
                    <p class="mt-4 text-lg font-semibold">No detailers near {{ $postcode }} yet</p>
                    <p class="mt-1 text-zinc-600">We're adding detailers every week. Try a nearby postcode{{ $category || $where ? ', any service or anywhere' : '' }}.</p>
                </div>
            @else
                <ul class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach ($results as $business)
                        @php
                            $comesToYou = $business->service_mode->coversMobile() && $business->distance_miles <= $business->coverage_miles;
                            $hasUnit = $business->service_mode->coversUnit() && $business->distance_miles <= config('bookings.unit_search_radius_miles');
                            $free = $nextFree[$business->id] ?? null;
                        @endphp
                        <li>
                            <a href="{{ route('detailers.show', $business) }}" class="group block">
                                <div class="relative aspect-[16/9] overflow-hidden rounded-2xl bg-zinc-100 sm:aspect-[4/3]">
                                    @if ($business->cover_photo_path)
                                        <img src="{{ Storage::disk(config('filesystems.media_disk'))->url($business->cover_photo_path) }}" alt="" class="size-full object-cover transition duration-300 group-hover:scale-[1.03]">
                                    @else
                                        <div class="flex size-full items-center justify-center">
                                            <x-monogram :business="$business" class="size-20 bg-white text-2xl" />
                                        </div>
                                    @endif
                                    @if ($comesToYou)
                                        <span class="absolute top-3 left-3 rounded-full bg-white px-2.5 py-1 text-xs font-semibold shadow-sm">Comes to you</span>
                                    @endif
                                </div>
                                <div class="mt-3 flex items-start justify-between gap-3">
                                    <h2 class="font-semibold group-hover:underline">{{ $business->name }}</h2>
                                    <x-stars :rating="$business->rating" :count="$business->review_count" class="shrink-0" />
                                </div>
                                <p class="mt-0.5 text-[15px] text-zinc-600">
                                    {{ $comesToYou ? 'Mobile' : '' }}{{ $comesToYou && $hasUnit ? ' · ' : '' }}{{ $hasUnit ? 'Unit '.Format::miles($business->distance_miles).' away' : '' }}
                                </p>
                                <p class="text-[15px] text-zinc-600">{{ $free ? 'Next free '.Format::when($free) : 'Fully booked for two weeks' }}</p>
                                @if ($business->from_pence)
                                    <p class="mt-1.5 text-[15px]"><span class="font-semibold">from {{ Format::money($business->from_pence) }}</span></p>
                                @endif
                            </a>
                        </li>
                    @endforeach
                </ul>
                <div class="mt-10">{{ $results->links() }}</div>
            @endif
        @endif
    </div>
</x-layouts::app>
