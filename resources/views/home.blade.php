@php
    use App\Support\Format;
    $icons = [
        'exterior-wash' => 'heroicon-o-sparkles', 'full-valet' => 'heroicon-o-check-badge', 'interior-deep-clean' => 'heroicon-o-hand-raised',
        'machine-polish' => 'heroicon-o-sun', 'paint-correction' => 'heroicon-o-paint-brush', 'ceramic-coating' => 'heroicon-o-beaker',
        'headlight-restoration' => 'heroicon-o-light-bulb', 'engine-bay-clean' => 'heroicon-o-cog-6-tooth',
    ];
    $blurbs = [
        'exterior-wash' => 'Snow foam, two-bucket hand wash and dry.',
        'full-valet' => 'Inside and out, wheels to headlining.',
        'interior-deep-clean' => 'Seats, carpets and every surface, deep cleaned.',
        'machine-polish' => 'Swirls and haze out, depth and gloss back.',
        'paint-correction' => 'Multi-stage polishing for a flawless finish.',
        'ceramic-coating' => 'Hard-wearing protection that beads water for years.',
        'headlight-restoration' => 'Yellowed lenses clear again, and safer.',
        'engine-bay-clean' => 'Degreased, dressed and showroom tidy.',
    ];
    // Licensed from Unsplash (credits in the README). Ceramic coating keeps the beaded paint, which is what it looks like.
    $photos = [
        'exterior-wash' => 'foam-wash.jpg', 'full-valet' => 'wheel-clean.jpg', 'interior-deep-clean' => 'interior-detail.jpg',
        'machine-polish' => 'machine-polish.jpg', 'paint-correction' => 'machine-polish.jpg',
    ];
    $showRating = $stats['reviews'] >= 10;
    $postcode = session('search.postcode', '');
@endphp
<x-layouts::app dark-header>
    {{-- Hero --}}
    <section class="surface-dark on-dark relative -mt-[72px] overflow-hidden pt-[72px] text-white">
        <div class="container-page grid grid-cols-1 items-center gap-12 pt-14 pb-28 lg:grid-cols-[1.15fr_1fr] lg:pt-20 lg:pb-36">
            <div>
                <p class="eyebrow">Car detailing, booked in minutes</p>
                <h1 class="display mt-4 text-[3.25rem] leading-[0.92] sm:text-7xl xl:text-[5rem]">Showroom shine.<br><span class="text-brand">Wherever you park.</span></h1>
                <p class="mt-6 max-w-lg text-lg text-zinc-300">Vetted, insured detailers who come to your door or work from their own unit. See the real price for your car and pick a time that's actually free.</p>

                <form method="GET" action="{{ route('search') }}" role="search" class="mt-9 flex max-w-xl items-center gap-2 rounded-full bg-white p-2 shadow-[0_20px_60px_rgba(0,0,0,0.45)]">
                    <x-heroicon-m-map-pin class="ml-3 size-5 shrink-0 text-zinc-400" aria-hidden="true" />
                    <label for="hero-postcode" class="sr-only">Your postcode</label>
                    <input id="hero-postcode" name="postcode" value="{{ $postcode }}" required autocomplete="postal-code" placeholder="Your postcode"
                           class="min-w-0 flex-1 bg-transparent py-2 text-[17px] text-ink uppercase placeholder:normal-case placeholder:text-zinc-400 focus:outline-none">
                    <button class="btn btn-primary h-12 rounded-full px-6 text-base">
                        <span class="hidden sm:inline">Find detailers</span><span class="sm:hidden">Search</span>
                        <x-heroicon-m-arrow-right class="size-5" aria-hidden="true" />
                    </button>
                </form>

                <div class="mt-7 flex flex-wrap gap-x-6 gap-y-2 text-sm text-zinc-300">
                    @if ($showRating)
                        <span class="flex items-center gap-1.5"><x-heroicon-s-star class="size-4 text-brand" aria-hidden="true" /> <strong class="text-white">{{ number_format($stats['rating'], 1) }}</strong> from {{ number_format($stats['reviews']) }} reviews</span>
                    @endif
                    <span class="flex items-center gap-1.5"><x-heroicon-m-shield-check class="size-4 text-brand" aria-hidden="true" /> Insured and vetted</span>
                    <span class="flex items-center gap-1.5"><x-heroicon-m-lock-closed class="size-4 text-brand" aria-hidden="true" /> Free to cancel up to {{ config('bookings.cancellation.full_refund_until_hours_before') }}h before</span>
                </div>
            </div>

            <div class="relative">
                <x-before-after class="aspect-[5/4] rounded-[28px] ring-1 ring-white/10 shadow-[0_40px_120px_rgba(11,163,250,0.18)]" />
                @if ($spotlight)
                    <a href="{{ route('detailers.show', $spotlight) }}" class="relative mt-4 flex w-full items-center gap-3 rounded-2xl bg-white p-3 pr-4 text-ink shadow-[0_24px_60px_rgba(0,0,0,0.35)] transition hover:-translate-y-0.5 sm:absolute sm:-bottom-8 sm:-left-8 sm:mt-0 sm:w-[290px]">
                        <x-monogram :business="$spotlight" class="size-12" />
                        <span class="min-w-0 flex-1">
                            <span class="flex items-center justify-between gap-2"><span class="truncate font-semibold">{{ $spotlight->name }}</span>
                                @if ($spotlight->review_count)<span class="flex shrink-0 items-center gap-0.5 text-sm font-semibold"><x-heroicon-s-star class="size-3.5" aria-hidden="true" />{{ number_format($spotlight->rating, 1) }}</span>@endif
                            </span>
                            <span class="block text-sm text-zinc-600">{{ $spotlightFree ? 'Next free '.Format::when($spotlightFree) : 'Taking bookings' }}</span>
                        </span>
                    </a>
                @endif
            </div>
        </div>
    </section>

    {{-- Trust strip --}}
    <section class="relative z-10 -mt-12">
        <div class="container-page">
            <ul class="grid gap-px overflow-hidden rounded-2xl border border-zinc-200 bg-zinc-200 shadow-[0_18px_50px_rgba(10,12,16,0.12)] sm:grid-cols-2 lg:grid-cols-4">
                @foreach ([
                    ['heroicon-o-shield-check', 'Vetted and insured', 'We check every detailer\'s insurance before they go live.'],
                    ['heroicon-o-tag', 'Real prices for your car', 'Priced by size, so what you see is what you pay.'],
                    ['heroicon-o-camera', 'Before and after photos', 'Every job, sent to you when it\'s done.'],
                    ['heroicon-o-banknotes', 'Paid after the job', 'Detailers are paid once you\'ve had '.config('bookings.problem_window_hours').' hours to check.'],
                ] as [$icon, $title, $text])
                    <li class="flex gap-4 bg-white p-6">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-brand/10 text-brand-deep"><x-dynamic-component :component="$icon" class="size-6" aria-hidden="true" /></span>
                        <span><span class="block font-semibold">{{ $title }}</span><span class="mt-0.5 block text-sm text-zinc-600">{{ $text }}</span></span>
                    </li>
                @endforeach
            </ul>
        </div>
    </section>

    {{-- Services --}}
    <section class="container-page py-24">
        <div class="flex flex-col justify-between gap-4 sm:flex-row sm:items-end">
            <div>
                <p class="eyebrow">Treatments</p>
                <h2 class="display mt-2 text-5xl sm:text-6xl">Pick your finish</h2>
            </div>
            <p class="max-w-sm text-zinc-600">From a quick wash to multi-year ceramic protection. Prices are the lowest live price near you.</p>
        </div>
        @php $categoryList = $categories->where('slug', '!=', 'other')->sortBy(fn ($c) => isset($fromPrices[$c->id]) ? 0 : 1)->values(); @endphp
        <div class="mt-10 grid gap-4 md:grid-cols-3">
            @foreach ($categoryList->take(3) as $i => $category)
                <a href="{{ route('search', ['service' => $category->slug, 'postcode' => $postcode ?: null]) }}"
                   class="group relative flex min-h-80 flex-col justify-end overflow-hidden rounded-3xl p-7 text-white">
                    <div class="absolute inset-0 transition duration-700 group-hover:scale-105">
                        @if (isset($photos[$category->slug]))
                            <img src="{{ asset('images/photos/'.$photos[$category->slug]) }}" alt="" loading="lazy" decoding="async" class="size-full object-cover">
                        @else
                            <x-paint state="after" :id="'svc'.$i" :seed="11 + $i * 7" :beads="[34, 46, 70][$i]" :tint="['blue', 'graphite', 'pearl'][$i]" />
                        @endif
                    </div>
                    <div class="absolute inset-0 bg-gradient-to-t from-black/90 via-black/40 to-black/5"></div>
                    <div class="relative">
                        <x-dynamic-component :component="$icons[$category->slug] ?? 'heroicon-o-sparkles'" class="size-8 text-brand" aria-hidden="true" />
                        <h3 class="display mt-4 text-4xl">{{ $category->name }}</h3>
                        <p class="mt-1 text-zinc-300">{{ $blurbs[$category->slug] ?? '' }}</p>
                        <p class="mt-5 flex items-center justify-between text-sm font-semibold">
                            <span>{{ isset($fromPrices[$category->id]) ? 'From '.Format::money((int) $fromPrices[$category->id]) : 'See detailers' }}</span>
                            <span class="flex size-10 items-center justify-center rounded-full bg-white/20 transition group-hover:bg-brand group-hover:text-night"><x-heroicon-m-arrow-up-right class="size-5" aria-hidden="true" /></span>
                        </p>
                    </div>
                </a>
            @endforeach
        </div>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
            @foreach ($categoryList->slice(3) as $category)
                <a href="{{ route('search', ['service' => $category->slug, 'postcode' => $postcode ?: null]) }}"
                   class="group flex items-center gap-4 rounded-2xl border border-zinc-200 p-5 transition hover:-translate-y-0.5 hover:border-ink hover:shadow-lg lg:flex-col lg:items-start">
                    <x-dynamic-component :component="$icons[$category->slug] ?? 'heroicon-o-sparkles'" class="size-7 shrink-0" aria-hidden="true" />
                    <span>
                        <span class="block font-semibold">{{ $category->name }}</span>
                        <span class="block text-sm text-zinc-500">{{ isset($fromPrices[$category->id]) ? 'From '.Format::money((int) $fromPrices[$category->id]) : 'Coming soon near you' }}</span>
                    </span>
                </a>
            @endforeach
        </div>
    </section>

    {{-- How it works --}}
    <section id="how-it-works" class="surface-dark on-dark relative overflow-hidden text-white">
        <img src="{{ asset('images/photos/black-mercedes.jpg') }}" alt="" loading="lazy" decoding="async"
             class="pointer-events-none absolute inset-y-0 right-0 h-full w-full object-cover opacity-40 [mask-image:linear-gradient(to_right,transparent,black_70%)] sm:w-3/5">
        <div class="relative container-page py-24">
            <p class="eyebrow">How it works</p>
            <h2 class="display mt-2 max-w-2xl text-5xl sm:text-6xl">Clean car. No phone calls.</h2>
            <ol class="mt-14 grid gap-10 md:grid-cols-3">
                @foreach ([
                    ['Tell us about your car', 'Add your reg and size once. Every price you see after that is the price for your car.'],
                    ['Pick a detailer and a time', 'Compare ratings, prices and real free times. At your address or their unit.'],
                    ['Pay, and get your photos', 'Pay securely when you book. You get before and after photos, and they\'re paid after.'],
                ] as $i => [$heading, $text])
                    <li class="border-t border-white/15 pt-6">
                        <span class="display text-6xl text-brand">0{{ $i + 1 }}</span>
                        <h3 class="mt-3 text-xl font-semibold">{{ $heading }}</h3>
                        <p class="mt-2 text-zinc-400">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    {{-- Featured detailers --}}
    @if ($featured->isNotEmpty())
        <section class="container-page py-24">
            <div class="flex items-end justify-between gap-4">
                <div>
                    <p class="eyebrow">Top rated</p>
                    <h2 class="display mt-2 text-5xl sm:text-6xl">Detailers people rebook</h2>
                </div>
                <a href="{{ route('search', ['postcode' => $postcode ?: null, 'sort' => 'rating']) }}" class="link hidden sm:inline">See all</a>
            </div>
            <ul class="mt-10 grid gap-6 md:grid-cols-3">
                @foreach ($featured as $i => $business)
                    <li>
                        <a href="{{ route('detailers.show', $business) }}" class="group block">
                            <div class="relative aspect-[4/3] overflow-hidden rounded-3xl">
                                @if ($business->cover_photo_path)
                                    <img src="{{ Storage::disk(config('filesystems.media_disk'))->url($business->cover_photo_path) }}" alt="" class="size-full object-cover transition duration-500 group-hover:scale-105">
                                @else
                                    {{-- No cover photo yet: a licensed stock photo, with the detailer's initials so cards still tell apart. --}}
                                    <img src="{{ asset('images/photos/'.['wheel-clean.jpg', 'black-mercedes.jpg', 'interior-detail.jpg', 'black-car.jpg', 'foam-wash.jpg'][$i % 5]) }}" alt="" loading="lazy" decoding="async" class="size-full object-cover transition duration-500 group-hover:scale-105">
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/50 via-transparent to-transparent"></div>
                                    <span class="absolute bottom-4 left-4 flex size-11 items-center justify-center rounded-xl bg-white text-sm font-bold text-ink shadow">{{ collect(explode(' ', $business->name))->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->join('') }}</span>
                                @endif
                                @if ($business->service_mode->coversMobile())
                                    <span class="absolute top-4 left-4 rounded-full bg-white px-3 py-1 text-xs font-semibold">Comes to you</span>
                                @endif
                            </div>
                            <div class="mt-4 flex items-start justify-between gap-3">
                                <h3 class="text-lg font-semibold group-hover:underline">{{ $business->name }}</h3>
                                <x-stars :rating="$business->rating" :count="$business->review_count" />
                            </div>
                            <p class="text-zinc-600">{{ Str::before($business->base_postcode, ' ') }} · from {{ Format::money($business->from_pence) }}</p>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    {{-- Reviews --}}
    @if ($reviews->isNotEmpty())
        <section class="bg-zinc-50">
            <div class="container-page py-24">
                <p class="eyebrow">From customers</p>
                <h2 class="display mt-2 text-5xl sm:text-6xl">Every review is a real job</h2>
                <ul class="mt-10 grid gap-5 md:grid-cols-3">
                    @foreach ($reviews as $review)
                        <li class="flex flex-col rounded-3xl bg-white p-7 shadow-sm ring-1 ring-zinc-200">
                            <p class="flex gap-0.5" aria-label="{{ $review->rating }} out of 5">@foreach (range(1, 5) as $n)<x-heroicon-s-star class="size-4 {{ $n <= $review->rating ? 'text-brand' : 'text-zinc-200' }}" aria-hidden="true" />@endforeach</p>
                            <blockquote class="mt-4 flex-1 text-lg leading-relaxed">"{{ $review->comment }}"</blockquote>
                            <p class="mt-6 text-sm"><span class="font-semibold">{{ Str::before($review->customer->name, ' ') }}</span> <span class="text-zinc-500">· booked {{ $review->business->name }}</span></p>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif

    {{-- For detailers --}}
    <section class="container-page py-24">
        <div class="grid items-center gap-10 overflow-hidden rounded-[32px] bg-brand p-8 text-night sm:p-14 lg:grid-cols-2">
            <div>
                <p class="text-xs font-semibold tracking-[0.14em] uppercase">For detailers</p>
                <h2 class="display mt-3 text-5xl sm:text-6xl">Fill your diary. Not your inbox.</h2>
                <p class="mt-4 max-w-md text-lg">Set your prices and hours once. Customers book your real free times, pay up front, and you're paid after every job.</p>
                <a href="{{ url('/partner/register') }}" class="btn btn-dark mt-8 h-12 px-6 text-base">List your business <x-heroicon-m-arrow-right class="size-5" aria-hidden="true" /></a>
            </div>
            <div class="relative">
                <img src="{{ asset('images/photos/machine-polish.jpg') }}" alt="A detailer machine polishing a car bonnet" loading="lazy" decoding="async" class="aspect-[4/3] w-full rounded-3xl object-cover shadow-[0_24px_60px_rgba(5,7,10,0.35)]">
                <ul class="mt-4 grid gap-2 text-[15px] font-semibold sm:grid-cols-2">
                    @foreach (['Customers book themselves', 'Your prices, per car size', 'Paid by Stripe to your bank', 'Photos protect you'] as $point)
                        <li class="flex items-center gap-2 rounded-xl bg-white/45 px-3 py-2.5"><x-heroicon-m-check-circle class="size-5 shrink-0" aria-hidden="true" /> {{ $point }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    </section>

    {{-- Questions --}}
    <section id="questions" class="container-page grid gap-10 pb-12 lg:grid-cols-[1fr_2fr]">
        <div>
            <p class="eyebrow">Questions</p>
            <h2 class="display mt-2 text-5xl">Good to know</h2>
        </div>
        <div class="divide-y divide-zinc-200 border-y border-zinc-200">
            @foreach ([
                ['Who are the detailers?', 'Independent local businesses. We check their insurance and approve each one before they appear here.'],
                ['What does it cost?', 'The price you see is for your car\'s size, with any extras you add. There are no booking fees on top.'],
                ['Can I cancel?', 'Yes, from your booking. You get a full refund up to '.config('bookings.cancellation.full_refund_until_hours_before').' hours before, and '.config('bookings.cancellation.late_refund_percent').'% back after that.'],
                ['What if I\'m not happy?', 'Report a problem within '.config('bookings.problem_window_hours').' hours of the job. We hold the detailer\'s payment until it\'s sorted.'],
                ['Do they need water or power?', 'Most mobile detailers bring their own. They\'ll need somewhere to park next to your car.'],
            ] as [$q, $a])
                <details class="group py-5">
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-4 text-lg font-semibold">
                        {{ $q }}
                        <span class="flex size-8 shrink-0 items-center justify-center rounded-full border border-zinc-300 transition group-open:rotate-45 group-open:border-ink group-open:bg-ink group-open:text-white"><x-heroicon-m-plus class="size-4" aria-hidden="true" /></span>
                    </summary>
                    <p class="mt-3 max-w-2xl text-zinc-600">{{ $a }}</p>
                </details>
            @endforeach
        </div>
    </section>
</x-layouts::app>
