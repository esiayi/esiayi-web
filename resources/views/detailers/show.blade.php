@php use App\Support\Format; use App\Domain\Catalogue\Enums\SizeClass; $area = Str::before($business->base_postcode, ' '); @endphp
<x-layouts::app :title="$business->name" :description="Str::limit($business->about ?? $business->name.', car detailing in '.$area.' on ESIAYI.', 155)">
    <div class="container-page pt-8">
        @if ($business->cover_photo_path)
            <div class="mb-8 aspect-[3/1] overflow-hidden rounded-3xl bg-zinc-100 max-sm:aspect-[16/9]">
                <img src="{{ Storage::disk(config('filesystems.media_disk'))->url($business->cover_photo_path) }}" alt="" class="size-full object-cover">
            </div>
        @endif

        <div class="grid gap-12 lg:grid-cols-[1fr_340px]">
            <div>
                <div class="flex items-center gap-5">
                    @unless ($business->cover_photo_path)
                        <x-monogram :business="$business" class="size-16 text-xl sm:size-20 sm:text-2xl" />
                    @endunless
                    <h1 class="text-3xl font-semibold tracking-tight sm:text-4xl">{{ $business->name }}</h1>
                </div>
                <div class="mt-3 flex flex-wrap items-center gap-x-3 gap-y-2 text-[15px]">
                    <x-stars :rating="$rating" :count="$reviewCount" size="lg" />
                    <span class="text-zinc-300" aria-hidden="true">·</span>
                    <span class="text-zinc-600">
                        @if ($business->service_mode->coversMobile()) Comes to you within {{ Format::miles($business->coverage_miles) }} of {{ $area }} @endif
                        @if ($business->service_mode->coversMobile() && $business->service_mode->coversUnit()) · @endif
                        @if ($business->service_mode->coversUnit()) Unit in {{ $area }}{{ $distance !== null ? ', '.Format::miles($distance).' from you' : '' }} @endif
                    </span>
                </div>

                <ul class="mt-6 grid gap-4 border-y border-zinc-200 py-6 sm:grid-cols-3">
                    <li class="flex gap-3"><x-heroicon-o-shield-check class="size-6 shrink-0" aria-hidden="true" /><span class="text-sm"><span class="block font-semibold">Insured</span><span class="text-zinc-600">Public liability, checked by us</span></span></li>
                    <li class="flex gap-3"><x-heroicon-o-check-badge class="size-6 shrink-0" aria-hidden="true" /><span class="text-sm"><span class="block font-semibold">Approved by ESIAYI</span><span class="text-zinc-600">Since {{ $business->approved_at?->format('F Y') }}</span></span></li>
                    <li class="flex gap-3"><x-heroicon-o-camera class="size-6 shrink-0" aria-hidden="true" /><span class="text-sm"><span class="block font-semibold">Photos of every job</span><span class="text-zinc-600">Before and after, sent to you</span></span></li>
                </ul>

                @if ($business->about)
                    <p class="mt-6 max-w-2xl text-[17px] leading-relaxed whitespace-pre-line text-zinc-700">{{ $business->about }}</p>
                @endif

                <h2 class="mt-12 text-2xl font-semibold tracking-tight">Services</h2>
                @if ($size)
                    <p class="mt-1 text-zinc-600">Prices for your {{ Str::lower($size->label()) }} car are shown first.</p>
                @endif
                <ul id="services" class="mt-6 scroll-mt-28 space-y-4">
                    @foreach ($business->services as $service)
                        @php
                            $prices = $service->prices->sortBy(fn ($p) => array_search($p->size_class, SizeClass::cases()));
                            $yours = $size ? $prices->firstWhere('size_class', $size) : null;
                        @endphp
                        <li class="card p-6">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                <div class="max-w-xl">
                                    <p class="eyebrow">{{ $service->category->name }}</p>
                                    <h3 class="mt-1 text-lg font-semibold">{{ $service->name }}</h3>
                                    @if ($service->description)
                                        <p class="mt-1.5 text-[15px] text-zinc-600">{{ $service->description }}</p>
                                    @endif
                                    <p class="mt-2 text-sm text-zinc-500">{{ match ($service->mode->value) { 'both' => 'At your address or their unit', 'mobile' => 'At your address', default => 'At their unit' } }}</p>
                                </div>
                                <div class="flex shrink-0 items-center gap-4 sm:flex-col sm:items-end">
                                    @if ($yours)
                                        <p class="text-right"><span class="text-xl font-semibold">{{ Format::money($yours->price_pence) }}</span><span class="block text-sm text-zinc-500">{{ Format::duration($yours->duration_min) }}</span></p>
                                    @else
                                        <p class="text-right text-sm text-zinc-500">from <span class="text-xl font-semibold text-ink">{{ Format::money($prices->min('price_pence')) }}</span></p>
                                    @endif
                                    <a href="{{ route('book', [$business, $service]) }}" class="btn btn-primary">Book</a>
                                </div>
                            </div>
                            <details class="group mt-4 border-t border-zinc-100 pt-4">
                                <summary class="flex cursor-pointer list-none items-center gap-1 text-sm font-semibold">
                                    Prices by car size <x-heroicon-m-chevron-down class="size-4 transition group-open:rotate-180" aria-hidden="true" />
                                </summary>
                                <dl class="mt-3 grid gap-x-8 gap-y-2 text-sm sm:grid-cols-2">
                                    @foreach ($prices as $price)
                                        <div class="flex justify-between gap-2 {{ $size === $price->size_class ? 'font-semibold' : '' }}">
                                            <dt class="text-zinc-600">{{ $price->size_class->label() }} <span class="text-zinc-400">· {{ $price->size_class->examples() }}</span></dt>
                                            <dd class="shrink-0">{{ Format::money($price->price_pence) }} <span class="text-zinc-500">· {{ Format::duration($price->duration_min) }}</span></dd>
                                        </div>
                                    @endforeach
                                </dl>
                                @if ($service->addOns->isNotEmpty())
                                    <p class="mt-3 text-sm text-zinc-600">Extras: {{ $service->addOns->map(fn ($a) => $a->name.' '.Format::money($a->price_pence))->join(', ') }}</p>
                                @endif
                            </details>
                        </li>
                    @endforeach
                </ul>

                <section class="mt-14" aria-labelledby="reviews">
                    <h2 id="reviews" class="flex items-center gap-2 text-2xl font-semibold tracking-tight">
                        @if ($reviewCount)<x-heroicon-s-star class="size-6" aria-hidden="true" /> {{ number_format($rating, 1) }} · {{ $reviewCount }} {{ Str::plural('review', $reviewCount) }}@else Reviews @endif
                    </h2>
                    <p class="mt-1 text-sm text-zinc-500">Only customers who booked and paid through ESIAYI can leave one.</p>
                    @if ($reviewCount)
                        <div class="mt-6 grid gap-10 md:grid-cols-[220px_1fr]">
                            <dl class="space-y-2 text-sm">
                                @foreach ([5, 4, 3, 2, 1] as $stars)
                                    @php $n = $ratingCounts[$stars] ?? 0; @endphp
                                    <div class="flex items-center gap-3">
                                        <dt class="w-3">{{ $stars }}</dt>
                                        <dd class="h-1 flex-1 overflow-hidden rounded-full bg-zinc-200"><div class="h-full bg-ink" style="width: {{ $reviewCount ? round($n / $reviewCount * 100) : 0 }}%"></div></dd>
                                    </div>
                                @endforeach
                            </dl>
                            <ul class="grid gap-8 sm:grid-cols-2">
                                @foreach ($reviews as $review)
                                    <li>
                                        <div class="flex items-center gap-3">
                                            <span class="flex size-10 items-center justify-center rounded-full bg-zinc-100 font-semibold">{{ mb_substr($review->customer->name, 0, 1) }}</span>
                                            <div>
                                                <p class="font-semibold">{{ Str::before($review->customer->name, ' ') }}</p>
                                                <p class="text-sm text-zinc-500">{{ $review->created_at->format('F Y') }}</p>
                                            </div>
                                        </div>
                                        <p class="mt-2 flex gap-0.5" aria-label="{{ $review->rating }} out of 5">
                                            @foreach (range(1, 5) as $i)<x-heroicon-s-star class="size-3.5 {{ $i <= $review->rating ? 'text-ink' : 'text-zinc-300' }}" aria-hidden="true" />@endforeach
                                        </p>
                                        @if ($review->comment)<p class="mt-2 text-[15px] text-zinc-700">{{ $review->comment }}</p>@endif
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @else
                        <p class="mt-6 text-zinc-600">No reviews yet. {{ $business->name }} is new on ESIAYI.</p>
                    @endif
                </section>
            </div>

            <aside class="lg:sticky lg:top-24 lg:self-start">
                <div class="card p-6 shadow-[0_6px_24px_rgba(0,0,0,0.06)]">
                    @php
                        $prices = $business->services->flatMap->prices;
                        $forYou = $size ? $prices->where('size_class', $size) : collect();
                        $cheapest = ($forYou->isNotEmpty() ? $forYou : $prices)->sortBy('price_pence')->first();
                    @endphp
                    <p><span class="text-2xl font-semibold">{{ Format::money($cheapest?->price_pence) }}</span> <span class="text-zinc-500">{{ $forYou->isNotEmpty() ? 'and up for your car' : 'and up' }}</span></p>
                    <div class="mt-4 rounded-xl border border-zinc-300 p-4">
                        <p class="text-xs font-semibold">Next free time</p>
                        <p class="mt-0.5 text-[15px]">{{ $nextFree ? Format::when($nextFree) : 'Fully booked for two weeks' }}</p>
                    </div>
                    @if ($business->services->count() === 1)
                        <a href="{{ route('book', [$business, $business->services->first()]) }}" class="btn btn-primary mt-4 w-full">Book {{ $business->services->first()->name }}</a>
                    @else
                        <a href="#services" class="btn btn-primary mt-4 w-full">Choose a service</a>
                    @endif
                    <p class="mt-3 text-center text-sm text-zinc-500">You won't be charged until you confirm.</p>
                </div>
            </aside>
        </div>
    </div>
</x-layouts::app>
