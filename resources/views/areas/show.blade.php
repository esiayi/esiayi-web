@php
    use App\Support\Format;
    $place = $borough ? "{$borough} ({$district})" : $district;
    $count = $results->total();
    $cheapest = $prices->min();
@endphp
<x-layouts::app
    :title="'Car valeting and detailing in '.$place"
    :description="$count ? 'Book one of '.$count.' vetted, insured car detailers covering '.$district.'. Real prices'.($cheapest ? ' from '.Format::money($cheapest) : '').', real free times, pay online.' : 'Car valeting and detailing in '.$place.' with ESIAYI.'"
>
    <x-slot:head>
        @unless ($indexable)
            <meta name="robots" content="noindex">
        @endunless
        <link rel="canonical" href="{{ route('areas.show', strtolower($district)) }}">
        @if ($count)
            <script type="application/ld+json">{!! json_encode([
                '@context' => 'https://schema.org',
                '@type' => 'ItemList',
                'name' => 'Car detailers covering '.$district,
                'itemListElement' => $results->getCollection()->values()->map(fn ($b, $i) => array_filter([
                    '@type' => 'ListItem',
                    'position' => $i + 1,
                    'item' => array_filter([
                        '@type' => 'AutoWash',
                        'name' => $b->name,
                        'url' => route('detailers.show', $b),
                        'priceRange' => $b->from_pence ? 'From '.Format::money($b->from_pence) : null,
                        'aggregateRating' => $b->review_count ? ['@type' => 'AggregateRating', 'ratingValue' => round($b->rating, 1), 'reviewCount' => $b->review_count] : null,
                    ]),
                ]))->all(),
            ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
        @endif
    </x-slot:head>

    <x-hero-band :seed="crc32($district) % 97" tint="blue">
        <div class="container-page py-12 sm:py-16">
            <nav class="text-sm text-zinc-300" aria-label="Breadcrumb"><a href="{{ route('home') }}" class="hover:text-white">ESIAYI</a> <span aria-hidden="true">/</span> Car valeting in {{ $district }}</nav>
            <h1 class="display mt-3 text-4xl sm:text-6xl">Car valeting in {{ $place }}</h1>
            <p class="mt-4 max-w-2xl text-lg text-zinc-300">
                @if ($count)
                    {{ $count }} vetted, insured {{ Str::plural('detailer', $count) }} cover {{ $district }}, at your address or their own unit. See the price for your car and book a real free time.
                @else
                    No detailers cover {{ $district }} yet. Leave your email and we'll tell you when one does.
                @endif
            </p>
            <div class="mt-6 max-w-2xl"><x-search-form :categories="App\Domain\Catalogue\Models\ServiceCategory::where('is_active', true)->orderBy('sort')->get()" size="sm" /></div>
        </div>
    </x-hero-band>

    <div class="container-page py-12">
        @if ($count)
            <h2 class="display text-3xl">Detailers covering {{ $district }}</h2>
            <ul class="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($results as $business)
                    <li>
                        <a href="{{ route('detailers.show', $business) }}" class="card flex h-full flex-col p-5 transition hover:border-ink">
                            <div class="flex items-start justify-between gap-3">
                                <span class="flex items-center gap-3">
                                    <x-monogram :business="$business" class="size-11" />
                                    <span class="font-semibold">{{ $business->name }}</span>
                                </span>
                                <x-stars :rating="$business->rating" :count="$business->review_count" class="shrink-0" />
                            </div>
                            <p class="mt-3 text-sm text-zinc-600">{{ $business->service_mode->coversMobile() ? 'Comes to you' : '' }}{{ $business->service_mode->coversMobile() && $business->service_mode->coversUnit() ? ' · ' : '' }}{{ $business->service_mode->coversUnit() ? 'Unit in '.Str::before($business->base_postcode, ' ') : '' }}</p>
                            @if ($business->from_pence)
                                <p class="mt-auto pt-4 text-[15px]"><span class="font-semibold">from {{ Format::money($business->from_pence) }}</span></p>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>

            @if ($categories->isNotEmpty())
                <h2 class="display mt-14 text-3xl">Prices in {{ $district }}</h2>
                <p class="mt-1 text-zinc-600">The lowest live price for each service among the detailers above. The price for your car depends on its size.</p>
                <table class="mt-5 w-full max-w-xl text-[15px]">
                    <tbody class="divide-y divide-zinc-200 border-y border-zinc-200">
                        @foreach ($categories as $category)
                            <tr><td class="py-3">{{ $category->name }}</td><td class="py-3 text-right font-semibold">from {{ Format::money($prices[$category->id]) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        @else
            <form method="POST" action="{{ route('waitlist') }}" class="card max-w-xl space-y-4 p-6">
                @csrf
                <x-field name="email" label="Email" type="email" required autocomplete="email" />
                <x-field name="postcode" label="Your postcode" required autocomplete="postal-code" :placeholder="$district.' 1AA'" />
                <button class="btn btn-primary">Tell me when there's a detailer</button>
            </form>
        @endif

        <section class="mt-14 max-w-3xl">
            <h2 class="display text-3xl">Booking a valet in {{ $district }}</h2>
            <dl class="mt-5 space-y-5 text-[15px]">
                <div><dt class="font-semibold">Are the detailers insured?</dt><dd class="mt-1 text-zinc-600">Yes. We check every detailer's insurance before they can take bookings, and again when it renews.</dd></div>
                <div><dt class="font-semibold">Do they come to me?</dt><dd class="mt-1 text-zinc-600">Many do. Mobile detailers wash on your drive, street or office car park. Others work from their own unit, where you can drop the car off.</dd></div>
                <div><dt class="font-semibold">What if I need to cancel?</dt><dd class="mt-1 text-zinc-600">It's free to cancel until {{ config('bookings.cancellation.full_refund_until_hours_before') }} hours before the job. After that you get {{ config('bookings.cancellation.late_refund_percent') }}% back.</dd></div>
                <div><dt class="font-semibold">When do I pay?</dt><dd class="mt-1 text-zinc-600">When you book, by card, Apple Pay or Google Pay. The detailer is paid after the job.</dd></div>
            </dl>
        </section>
    </div>
</x-layouts::app>
