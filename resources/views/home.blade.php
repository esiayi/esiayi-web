@php
    $icons = [
        'exterior-wash' => 'heroicon-o-sparkles', 'full-valet' => 'heroicon-o-check-badge', 'interior-deep-clean' => 'heroicon-o-hand-raised',
        'machine-polish' => 'heroicon-o-sun', 'paint-correction' => 'heroicon-o-paint-brush', 'ceramic-coating' => 'heroicon-o-beaker',
        'headlight-restoration' => 'heroicon-o-light-bulb', 'engine-bay-clean' => 'heroicon-o-cog-6-tooth',
    ];
@endphp
<x-layouts::app>
    <section class="container-page pt-12 pb-16 sm:pt-20 sm:pb-24">
        <div class="max-w-3xl">
            <h1 class="text-[2.5rem] leading-[1.05] font-semibold tracking-tight sm:text-6xl">Car detailing, done properly.</h1>
            <p class="mt-5 max-w-xl text-lg text-zinc-600">Vetted, insured detailers who come to your door or work from their own unit. See the real price for your car and book a free time in minutes.</p>
        </div>
        <div class="mt-10 max-w-4xl">
            <x-search-form :categories="$categories" :postcode="session('search.postcode', '')" />
        </div>
        <ul class="mt-8 flex flex-wrap gap-x-8 gap-y-3 text-sm text-zinc-600">
            <li class="flex items-center gap-2"><x-heroicon-m-shield-check class="size-5 text-ink" aria-hidden="true" /> Every detailer insured and checked</li>
            <li class="flex items-center gap-2"><x-heroicon-m-tag class="size-5 text-ink" aria-hidden="true" /> Prices for your car's size, up front</li>
            <li class="flex items-center gap-2"><x-heroicon-m-lock-closed class="size-5 text-ink" aria-hidden="true" /> Detailers are paid after the job</li>
        </ul>
    </section>

    <section class="border-t border-zinc-200">
        <div class="container-page py-16">
            <h2 class="text-2xl font-semibold tracking-tight">What do you need?</h2>
            <div class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($categories->where('slug', '!=', 'other') as $category)
                    <a href="{{ route('search', ['service' => $category->slug, 'postcode' => session('search.postcode')]) }}"
                       class="group flex flex-col gap-6 rounded-2xl border border-zinc-200 p-5 transition hover:border-ink">
                        <x-dynamic-component :component="$icons[$category->slug] ?? 'heroicon-o-sparkles'" class="size-7 text-ink" aria-hidden="true" />
                        <span class="font-semibold">{{ $category->name }}</span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    <section id="how-it-works" class="border-t border-zinc-200 bg-zinc-50">
        <div class="container-page grid gap-10 py-16 lg:grid-cols-[1fr_2fr]">
            <div>
                <h2 class="text-2xl font-semibold tracking-tight">How it works</h2>
                <p class="mt-3 text-zinc-600">From search to a clean car without a phone call.</p>
            </div>
            <ol class="grid gap-8 sm:grid-cols-3">
                @foreach ([
                    ['Tell us about your car', 'Prices depend on its size, so what you see is what you pay.'],
                    ['Choose a time that works', 'Only real free times, at your address or the detailer\'s unit.'],
                    ['Pay, and relax', 'You get before and after photos. The detailer is paid once the job is done.'],
                ] as $i => [$heading, $text])
                    <li>
                        <span class="flex size-9 items-center justify-center rounded-full bg-ink text-sm font-semibold text-white">{{ $i + 1 }}</span>
                        <h3 class="mt-4 font-semibold">{{ $heading }}</h3>
                        <p class="mt-1.5 text-[15px] text-zinc-600">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </div>
    </section>

    <section class="border-t border-zinc-200">
        <div class="container-page grid gap-10 py-16 lg:grid-cols-2">
            <div class="rounded-3xl bg-ink p-8 text-white sm:p-12">
                <p class="eyebrow text-zinc-400">For detailers</p>
                <h2 class="mt-3 text-3xl font-semibold tracking-tight">Fill your diary, not your inbox.</h2>
                <p class="mt-4 max-w-md text-zinc-300">Set your prices and hours once. Customers book real free times, pay up front, and you're paid after every job.</p>
                <a href="{{ url('/partner/register') }}" class="btn mt-8 bg-white text-ink hover:bg-zinc-200">List your business</a>
            </div>
            <div id="questions">
                <h2 class="text-2xl font-semibold tracking-tight">Questions</h2>
                <div class="mt-6 divide-y divide-zinc-200 border-y border-zinc-200">
                    @foreach ([
                        ['Who are the detailers?', 'Independent local businesses. We check their insurance and approve each one before they appear here.'],
                        ['What does it cost?', 'The price you see is for your car\'s size, with any extras you add. There are no booking fees on top.'],
                        ['Can I cancel?', 'Yes, from your booking. You get a full refund up to '.config('bookings.cancellation.full_refund_until_hours_before').' hours before, and '.config('bookings.cancellation.late_refund_percent').'% back after that.'],
                        ['What if I\'m not happy?', 'Report a problem within '.config('bookings.problem_window_hours').' hours of the job. We hold the detailer\'s payment until it\'s sorted.'],
                        ['Do they need water or power?', 'Most mobile detailers bring their own. They\'ll need somewhere to park next to your car.'],
                    ] as [$q, $a])
                        <details class="group py-4">
                            <summary class="flex cursor-pointer list-none items-center justify-between gap-4 font-semibold">
                                {{ $q }}
                                <x-heroicon-m-chevron-down class="size-5 shrink-0 transition group-open:rotate-180" aria-hidden="true" />
                            </summary>
                            <p class="mt-2 text-[15px] text-zinc-600">{{ $a }}</p>
                        </details>
                    @endforeach
                </div>
            </div>
        </div>
    </section>
</x-layouts::app>
