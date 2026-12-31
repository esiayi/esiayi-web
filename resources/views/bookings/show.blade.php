@php
    use App\Support\Format;
    use App\Domain\Accounts\Enums\ServiceMode;
    use App\Domain\Bookings\Enums\BookingStatus;
    use App\Domain\Bookings\Support\CancellationPolicy;
    $openIssue = $booking->issues->firstWhere('status', 'open');
@endphp
<x-layouts::app :title="'Booking '.$booking->reference">
    <div class="container-page {{ $booking->isHeld() ? 'max-w-5xl' : 'max-w-3xl' }} py-10">
        @php
            $paid = $booking->payment?->status->isPaid();
            $live = in_array($booking->status, [BookingStatus::Confirmed, BookingStatus::InProgress, BookingStatus::Completed, BookingStatus::PaidOut, BookingStatus::Disputed], true);
            $unitAddress = "{$booking->business->unit_address}, {$booking->business->base_postcode}";
            $steps = array_filter([
                ['Booked', $booking->confirmed_at],
                $booking->mode === ServiceMode::Mobile ? ['On the way', $booking->on_the_way_at] : null,
                ['Started', $booking->started_at],
                ['Done', $booking->completed_at],
            ]);
        @endphp
        <div class="on-dark -mx-5 overflow-hidden rounded-none bg-night px-5 py-8 text-white sm:mx-0 sm:rounded-3xl sm:px-8 sm:py-10 relative">
            <div class="pointer-events-none absolute inset-0 opacity-50 [mask-image:linear-gradient(to_right,transparent,black_60%)]"><x-paint state="after" id="booking-band" :seed="$booking->id * 5" :beads="40" /></div>
            <div class="relative">
                <p class="eyebrow">Booking {{ $booking->reference }}</p>
                <h1 class="display mt-2 text-4xl sm:text-5xl">{{ Format::local($booking->starts_at)->format('l j F') }}</h1>
                <p class="mt-1 text-lg text-zinc-300">{{ Format::local($booking->starts_at)->format('H:i') }} to {{ Format::local($booking->ends_at)->format('H:i') }} · {{ $booking->business->name }}</p>
            </div>
        </div>

        @if ($booking->isHeld())
            <div class="mt-8 grid gap-6 lg:grid-cols-[minmax(0,1fr)_360px] lg:items-start">
                <div class="card p-6 shadow-[0_6px_24px_rgba(0,0,0,0.06)]">
                    <div class="flex items-baseline justify-between gap-4">
                        <h2 class="text-xl font-semibold">Pay {{ Format::money($booking->total_pence) }}</h2>
                        <p class="text-sm font-semibold text-amber-700">Held until {{ Format::local($booking->hold_expires_at)->format('H:i') }}</p>
                    </div>
                    <div class="mt-5">
                        <livewire:pay-for-booking :booking="$booking" />
                    </div>
                </div>

                <aside class="card divide-y divide-zinc-200 lg:sticky lg:top-24" aria-label="Your booking">
                    <div class="flex items-center gap-4 p-5">
                        <x-monogram :business="$booking->business" class="size-12" />
                        <div>
                            <p class="font-semibold">{{ $booking->service?->name ?? $booking->items->first()?->name }}</p>
                            <p class="text-sm text-zinc-600">{{ $booking->business->name }}</p>
                        </div>
                    </div>
                    <dl class="space-y-3 p-5 text-[15px]">
                        <div class="flex justify-between gap-4"><dt class="text-zinc-500">When</dt><dd class="text-right font-medium">{{ Format::local($booking->starts_at)->format('D j M, H:i') }}</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-zinc-500">Takes about</dt><dd class="text-right font-medium">{{ Format::duration($booking->duration_min) }}</dd></div>
                        <div class="flex justify-between gap-4"><dt class="text-zinc-500">Car</dt><dd class="text-right font-medium">{{ $booking->vehicle_registration }}</dd></div>
                        <div class="flex justify-between gap-4">
                            <dt class="text-zinc-500">Where</dt>
                            <dd class="text-right font-medium">
                                @if ($booking->mode === ServiceMode::Mobile)
                                    {{ collect([$booking->address_line_1, $booking->postcode])->filter()->join(', ') }}
                                @else
                                    Their unit in {{ Str::before($booking->business->base_postcode, ' ') }}
                                @endif
                            </dd>
                        </div>
                    </dl>
                    <table class="w-full text-[15px]">
                        <tbody>
                            @foreach ($booking->items as $item)
                                <tr><td class="px-5 pt-3 text-zinc-600">{{ $item->name }}</td><td class="px-5 pt-3 text-right">{{ Format::money($item->price_pence) }}</td></tr>
                            @endforeach
                            <tr class="font-semibold"><td class="px-5 pt-4 pb-5">Total</td><td class="px-5 pt-4 pb-5 text-right">{{ Format::money($booking->total_pence) }}</td></tr>
                        </tbody>
                    </table>
                    <div class="space-y-3 p-5 text-sm text-zinc-600">
                        <p>{{ CancellationPolicy::describeFor($booking->starts_at->toImmutable()) }}</p>
                        @if ($booking->mode === ServiceMode::Unit)
                            <p>You'll see the unit's full address once you've paid.</p>
                        @endif
                        <x-confirm-form :action="route('bookings.release', $booking)" title="Free up this time?" confirm="Yes, free it up" cancel="Keep it">
                            <x-slot:trigger>
                                <button type="button" class="link text-sm" x-on:click="open = true">Change my mind and free this time</button>
                            </x-slot:trigger>
                            You haven't been charged. {{ Format::local($booking->starts_at)->format('l j F \a\t H:i') }} goes back on sale and anyone can book it.
                        </x-confirm-form>
                    </div>
                </aside>
            </div>
        @elseif ($live)
            <ol class="mt-8 grid gap-2" style="grid-template-columns: repeat({{ count($steps) }}, minmax(0, 1fr));" aria-label="Progress">
                @foreach ($steps as [$label, $at])
                    <li>
                        <div class="h-1.5 rounded-full {{ $at ? 'bg-brand' : 'bg-zinc-200' }}"></div>
                        <p class="mt-2 text-sm font-semibold {{ $at ? '' : 'text-zinc-400' }}">{{ $label }}</p>
                        <p class="text-xs text-zinc-500">{{ $at ? Format::local($at)->format('D j M, H:i') : '' }}</p>
                    </li>
                @endforeach
            </ol>
        @else
            <p class="mt-6 inline-flex rounded-full bg-zinc-100 px-3 py-1 text-sm font-semibold">{{ $booking->status->customerLabel() }}</p>
        @endif

        @if ($topUp = $booking->pendingTopUp())
            <section class="card mt-8 border-amber-300 p-6 shadow-[0_6px_24px_rgba(0,0,0,0.06)]">
                <p class="eyebrow text-amber-700">Action needed</p>
                <h2 class="mt-1 text-xl font-semibold">Your car is {{ strtolower($topUp->to_size->label()) }}, not {{ strtolower($topUp->from_size->label()) }}</h2>
                <p class="mt-1 text-[15px] text-zinc-600">{{ $booking->business->name }} checked your car. Bigger cars take longer, so the job costs {{ Format::money($topUp->amount_pence) }} more. They'll start as soon as you've paid.</p>
                <div class="mt-5">
                    <livewire:pay-for-booking :booking="$booking" :top-up="$topUp" :key="'top-up-'.$topUp->id" />
                </div>
                <p class="mt-3 text-sm text-zinc-500">Think the size is wrong? <a href="mailto:{{ config('mail.from.address') }}?subject={{ rawurlencode('Car size on booking '.$booking->reference) }}" class="link">Tell us</a> before you pay.</p>
            </section>
        @endif

        @if ($paid && $live && ! $booking->completed_at)
            <div class="mt-6 flex flex-wrap gap-2">
                <a href="{{ route('bookings.calendar', $booking) }}" class="btn btn-secondary btn-sm"><x-heroicon-m-calendar class="size-4" aria-hidden="true" /> Add to calendar</a>
                @if ($booking->mode === ServiceMode::Unit)
                    <a href="https://www.google.com/maps/search/?api=1&query={{ urlencode($unitAddress) }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm"><x-heroicon-m-map-pin class="size-4" aria-hidden="true" /> Directions</a>
                @endif
                @if ($booking->business->phone)
                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $booking->business->phone) }}" class="btn btn-secondary btn-sm"><x-heroicon-m-phone class="size-4" aria-hidden="true" /> Call {{ Str::before($booking->business->name, ' ') }}</a>
                @endif
            </div>
        @endif

        @unless ($booking->isHeld())
        <div class="card mt-8 divide-y divide-zinc-200">
            <a href="{{ route('detailers.show', $booking->business) }}" class="flex items-center gap-4 p-5 hover:bg-zinc-50">
                <x-monogram :business="$booking->business" class="size-12" />
                <div class="flex-1">
                    <p class="font-semibold">{{ $booking->business->name }}</p>
                    <p class="text-sm text-zinc-600">{{ $booking->service?->name ?? $booking->items->first()?->name }}</p>
                </div>
                <x-heroicon-m-chevron-right class="size-5 text-zinc-400" aria-hidden="true" />
            </a>
            <dl class="grid gap-5 p-5 text-[15px] sm:grid-cols-2">
                <div><dt class="text-sm text-zinc-500">Car</dt><dd class="mt-0.5 font-semibold">{{ $booking->vehicle_registration }}<span class="font-normal text-zinc-600">{{ $booking->vehicle_description ? ', '.$booking->vehicle_description : '' }}</span></dd></div>
                <div><dt class="text-sm text-zinc-500">Takes about</dt><dd class="mt-0.5 font-semibold">{{ Format::duration($booking->duration_min) }}</dd></div>
                <div class="sm:col-span-2">
                    <dt class="text-sm text-zinc-500">Where</dt>
                    <dd class="mt-0.5 font-semibold">
                        @if ($booking->mode === ServiceMode::Mobile)
                            {{ collect([$booking->address_line_1, $booking->address_line_2, $booking->town, $booking->postcode])->filter()->join(', ') }}
                        @elseif ($paid)
                            {{ $unitAddress }}
                        @else
                            <span class="font-normal text-zinc-600">Their unit in {{ Str::before($booking->business->base_postcode, ' ') }}. You'll see the address once you've paid.</span>
                        @endif
                    </dd>
                </div>
            </dl>
            <table class="w-full text-[15px]">
                <tbody>
                    @foreach ($booking->items as $item)
                        <tr><td class="px-5 pt-3 text-zinc-600">{{ $item->name }}</td><td class="px-5 pt-3 text-right">{{ Format::money($item->price_pence) }}</td></tr>
                    @endforeach
                    @php $paidTopUps = $booking->topUps->where('status', App\Domain\Bookings\Enums\TopUpStatus::Paid); @endphp
                    @foreach ($paidTopUps as $paidTopUp)
                        <tr><td class="px-5 pt-3 text-zinc-600">Bigger car ({{ $paidTopUp->from_size->label() }} to {{ $paidTopUp->to_size->label() }})</td><td class="px-5 pt-3 text-right">{{ Format::money($paidTopUp->amount_pence) }}</td></tr>
                    @endforeach
                    <tr class="font-semibold"><td class="px-5 pt-4 pb-5">Total</td><td class="px-5 pt-4 pb-5 text-right">{{ Format::money($booking->total_pence + $paidTopUps->sum('amount_pence')) }}</td></tr>
                    @if ($paid)
                        <tr><td colspan="2" class="px-5 pb-4 text-sm text-zinc-500">Paid {{ Format::local($booking->payment->paid_at)->format('j M Y') }} to ESIAYI as agent for {{ $booking->business->name }}{{ $booking->business->vat_number ? ', VAT number '.$booking->business->vat_number : '' }}.</td></tr>
                    @endif
                    @if ($booking->payment?->refunded_pence)
                        <tr class="text-zinc-600"><td class="px-5 pb-5">Refunded</td><td class="px-5 pb-5 text-right">−{{ Format::money($booking->payment->refunded_pence) }}</td></tr>
                    @endif
                </tbody>
            </table>
        </div>
        @endunless

        @if ($booking->rental && $booking->rental->status !== App\Domain\Fleet\Enums\RentalStatus::Cancelled)
            @php $rental = $booking->rental; @endphp
            <section class="card mt-8 p-5 text-[15px]">
                <h2 class="font-semibold">Courtesy car</h2>
                <p class="mt-1 text-zinc-700">{{ $rental->car->make_model }}, {{ $rental->car->gearbox }}, {{ $rental->car->registration }}</p>
                <p class="mt-1 text-zinc-600">Pick up at the unit from {{ Format::local($rental->starts_at)->format('H:i') }}, back by {{ Format::local($rental->ends_at)->format('H:i') }}. Bring your driving licence.</p>
                <p class="mt-1 text-zinc-600">{{ match ($rental->status) {
                    App\Domain\Fleet\Enums\RentalStatus::Reserved => 'We hold a '.Format::money($rental->deposit_pence).' deposit on your card at pickup.',
                    App\Domain\Fleet\Enums\RentalStatus::CheckedOut => 'Out with you. Your deposit is on hold.',
                    App\Domain\Fleet\Enums\RentalStatus::DamageClaim => 'Returned. We charged '.Format::money($rental->damage_charged_pence).' for damage; the photos are below.',
                    default => 'Returned. Your deposit has been released.',
                } }}</p>
                @if ($rental->inspections->isNotEmpty())
                    <div class="mt-3 grid grid-cols-2 gap-4">
                        @foreach ($rental->inspections as $inspection)
                            <div>
                                <p class="font-medium">{{ $inspection->stage === 'handover' ? 'At pickup' : 'At return' }}</p>
                                <p class="text-zinc-500">{{ number_format($inspection->mileage) }} miles · fuel {{ $inspection->fuel_eighths }}/8</p>
                                <div class="mt-2 grid grid-cols-3 gap-1">
                                    @foreach ($inspection->photos as $path)
                                        <a href="{{ Storage::disk(App\Domain\Bookings\Models\JobPhoto::disk())->temporaryUrl($path, now()->addMinutes(30)) }}" target="_blank" rel="noopener">
                                            <img src="{{ Storage::disk(App\Domain\Bookings\Models\JobPhoto::disk())->temporaryUrl($path, now()->addMinutes(30)) }}" alt="Car photo" class="aspect-square w-full rounded object-cover">
                                        </a>
                                    @endforeach
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        @endif

        @if ($paid && $live && (App\Domain\Bookings\Actions\SendBookingMessage::isOpen($booking) || $booking->messages()->exists()))
            <section class="card mt-8 p-5">
                <h2 class="text-lg font-semibold">Messages with {{ $booking->business->name }}</h2>
                <div class="mt-4"><livewire:booking-chat :booking="$booking" as="customer" :key="'chat-'.$booking->id" /></div>
            </section>
        @endif

        @if ($booking->photos->isNotEmpty())
            <section class="mt-10">
                <h2 class="text-xl font-semibold tracking-tight">Before and after</h2>
                @foreach (['before' => 'Before', 'after' => 'After'] as $stage => $label)
                    @php $photos = $booking->photos->where('stage', $stage); @endphp
                    @if ($photos->isNotEmpty())
                        <p class="mt-4 text-sm font-medium text-zinc-500">{{ $label }}</p>
                        <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-3">
                            @foreach ($photos as $photo)
                                <a href="{{ $photo->url() }}" target="_blank" rel="noopener"><img src="{{ $photo->url() }}" alt="{{ $label }} photo" class="aspect-square w-full rounded-xl object-cover"></a>
                            @endforeach
                        </div>
                    @endif
                @endforeach
                @if ($booking->detailer_notes)
                    <p class="mt-4 text-sm text-zinc-700"><span class="font-medium">From {{ $booking->business->name }}:</span> {{ $booking->detailer_notes }}</p>
                @endif
            </section>
        @endif

        @if ($booking->canBeReviewed())
            <form method="POST" action="{{ route('bookings.review', $booking) }}" class="card mt-10 space-y-4 p-6">
                @csrf
                <h2 class="text-xl font-semibold tracking-tight">How did {{ $booking->business->name }} do?</h2>
                <fieldset class="flex gap-2">
                    <legend class="sr-only">Rating out of 5</legend>
                    @foreach (range(1, 5) as $n)
                        <label class="flex size-12 cursor-pointer items-center justify-center rounded-full border border-zinc-300 text-[15px] font-semibold transition hover:border-ink has-checked:border-ink has-checked:bg-ink has-checked:text-white">
                            <input type="radio" name="rating" value="{{ $n }}" class="sr-only" required @checked(old('rating') == $n)> {{ $n }}
                        </label>
                    @endforeach
                </fieldset>
                @error('rating') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                <textarea name="comment" rows="3" class="input" placeholder="What stood out? (optional)">{{ old('comment') }}</textarea>
                <button class="btn btn-primary">Post review</button>
            </form>
        @elseif ($booking->review)
            <div class="card mt-8 p-5 text-sm">
                <p class="font-semibold">Your review: {{ $booking->review->rating }} out of 5</p>
                @if ($booking->review->comment)<p class="mt-1 text-zinc-700">{{ $booking->review->comment }}</p>@endif
            </div>
        @endif

        @if ($openIssue)
            <div class="mt-8 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                You reported a problem. We're looking into it and will email you.
            </div>
        @elseif ($booking->canReportProblem())
            <details class="mt-8">
                <summary class="cursor-pointer text-sm font-medium text-zinc-700">Something not right? Report a problem</summary>
                <form method="POST" action="{{ route('bookings.problem', $booking) }}" class="mt-3 space-y-3">
                    @csrf
                    <textarea name="description" rows="4" required minlength="10" class="input" placeholder="Tell us what happened">{{ old('description') }}</textarea>
                    @error('description') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
                    <button class="btn btn-secondary">Send to ESIAYI</button>
                    <p class="text-xs text-zinc-500">You can report a problem until {{ Format::when($booking->completed_at->addHours(config('bookings.problem_window_hours'))) }}. This job is covered by the <a href="{{ route('legal.guarantee') }}" class="underline">ESIAYI Guarantee</a>.</p>
                </form>
            </details>
        @endif

        @if ($booking->status === BookingStatus::Confirmed)
            <div class="mt-8 border-t border-zinc-200 pt-6">
                <p class="text-sm text-zinc-600">{{ CancellationPolicy::describe($booking) }}</p>
                @php $refund = CancellationPolicy::refundPence($booking); @endphp
                <x-confirm-form :action="route('bookings.cancel', $booking)" class="mt-3" title="Cancel this booking?" confirm="Yes, cancel it" cancel="Keep my booking" danger>
                    <x-slot:trigger>
                        <button type="button" class="btn btn-secondary" x-on:click="open = true">Cancel booking</button>
                    </x-slot:trigger>
                    @if ($refund === $booking->total_pence)
                        You'll get the full {{ Format::money($refund) }} back. It usually reaches your card in 5 to 10 days.
                    @elseif ($refund > 0)
                        It's less than 24 hours away, so you'll get {{ Format::money($refund) }} of {{ Format::money($booking->total_pence) }} back.
                    @else
                        You won't get money back for this booking.
                    @endif
                </x-confirm-form>
            </div>
        @endif

        @if (in_array($booking->status, [BookingStatus::Completed, BookingStatus::PaidOut], true) && $booking->service_id)
            <div class="card mt-10 flex flex-col gap-4 p-6 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <h2 class="text-lg font-semibold">Book {{ $booking->business->name }} again</h2>
                    <p class="text-[15px] text-zinc-600">Same car, place and extras, filled in for you. Pick a new time.</p>
                </div>
                <a href="{{ $booking->rebookUrl() }}" class="btn btn-primary shrink-0">Book again</a>
            </div>
        @endif

        @if (! $booking->isHeld() && $moreServices->isNotEmpty())
            <section class="mt-12">
                <h2 class="text-xl font-semibold tracking-tight">More from {{ $booking->business->name }}</h2>
                <p class="mt-1 text-[15px] text-zinc-600">Prices for your car ({{ strtolower($booking->size_class->label()) }}).</p>
                <div class="mt-4 grid gap-3 sm:grid-cols-3">
                    @foreach ($moreServices as $service)
                        @php $price = $service->prices->firstWhere('size_class', $booking->size_class) ?? $service->prices->sortBy('price_pence')->first(); @endphp
                        <a href="{{ route('book', [$booking->business, $service]) }}" class="card flex flex-col p-4 transition hover:border-ink">
                            <span class="font-semibold">{{ $service->name }}</span>
                            <span class="mt-1 text-sm text-zinc-600">{{ Format::money($price->price_pence) }} · {{ Format::duration($price->duration_min) }}</span>
                            <span class="mt-3 text-sm font-semibold">Book <span aria-hidden="true">→</span></span>
                        </a>
                    @endforeach
                </div>
            </section>
        @endif

        @unless ($booking->isHeld())
            <div class="mt-10 flex flex-wrap gap-3">
                <a href="{{ route('home') }}" class="btn btn-secondary"><x-heroicon-m-magnifying-glass class="size-4" aria-hidden="true" /> Find another detailer</a>
                <a href="{{ route('bookings.index') }}" class="btn btn-ghost">All your bookings</a>
            </div>
        @endunless
    </div>
</x-layouts::app>
