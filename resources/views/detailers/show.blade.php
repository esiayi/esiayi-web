@php use App\Support\Format; @endphp
<x-layouts::app :title="$business->name">
    <div class="mx-auto max-w-4xl px-4 py-10 sm:px-6">
        <h1 class="text-3xl font-semibold tracking-tight">{{ $business->name }}</h1>
        <p class="mt-1 text-sm font-medium">{{ $reviewCount ? number_format($rating, 1).' ★ from '.$reviewCount.' '.Str::plural('review', $reviewCount) : 'New on ESIAYI' }}</p>
        <p class="mt-2 text-sm text-zinc-600">
            @if ($business->service_mode->coversMobile())
                Comes to you within {{ Format::miles($business->coverage_miles) }} of {{ Str::before($business->base_postcode, ' ') }}.
            @endif
            @if ($business->service_mode->coversUnit())
                Unit in {{ Str::before($business->base_postcode, ' ') }}{{ $distance !== null ? ', '.Format::miles($distance).' from you' : '' }}.
            @endif
        </p>
        @if ($business->about)
            <p class="mt-6 max-w-2xl whitespace-pre-line text-zinc-700">{{ $business->about }}</p>
        @endif

        <h2 class="mt-10 text-lg font-semibold">Services</h2>
        <ul class="mt-4 space-y-4">
            @foreach ($business->services as $service)
                <li class="card p-5">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <p class="text-xs font-medium uppercase tracking-wide text-zinc-500">{{ $service->category->name }}</p>
                            <h3 class="mt-1 font-semibold">{{ $service->name }}</h3>
                            @if ($service->description)
                                <p class="mt-1 max-w-xl text-sm text-zinc-600">{{ $service->description }}</p>
                            @endif
                            <p class="mt-1 text-sm text-zinc-500">{{ $service->mode->value === 'both' ? 'At your address or their unit' : ($service->mode->value === 'mobile' ? 'At your address' : 'At their unit') }}</p>
                        </div>
                        <a href="{{ route('book', [$business, $service]) }}" class="btn btn-primary shrink-0">Book</a>
                    </div>
                    <dl class="mt-4 grid grid-cols-2 gap-x-6 gap-y-2 border-t border-zinc-100 pt-4 text-sm sm:grid-cols-3">
                        @foreach ($service->prices->sortBy(fn ($p) => array_search($p->size_class, App\Domain\Catalogue\Enums\SizeClass::cases())) as $price)
                            <div class="flex justify-between gap-2">
                                <dt class="text-zinc-600">{{ $price->size_class->label() }}</dt>
                                <dd><span class="font-medium">{{ Format::money($price->price_pence) }}</span> <span class="text-zinc-500">· {{ Format::duration($price->duration_min) }}</span></dd>
                            </div>
                        @endforeach
                    </dl>
                    @if ($service->addOns->isNotEmpty())
                        <p class="mt-3 text-sm text-zinc-600">Extras: {{ $service->addOns->map(fn ($a) => $a->name.' '.Format::money($a->price_pence))->join(', ') }}</p>
                    @endif
                </li>
            @endforeach
        </ul>

        @if ($reviews->isNotEmpty())
            <h2 class="mt-10 text-lg font-semibold">Reviews</h2>
            <p class="mt-1 text-sm text-zinc-500">Only customers who booked and paid can leave one.</p>
            <ul class="mt-4 space-y-4">
                @foreach ($reviews as $review)
                    <li class="border-b border-zinc-200 pb-4 text-sm">
                        <p class="font-medium">{{ $review->rating }} ★ <span class="font-normal text-zinc-500">· {{ Str::before($review->customer->name, ' ') }}, {{ $review->created_at->format('F Y') }}</span></p>
                        @if ($review->comment)<p class="mt-1 text-zinc-700">{{ $review->comment }}</p>@endif
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-layouts::app>
