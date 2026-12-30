@php use App\Support\Format; use App\Domain\Accounts\Enums\ServiceMode; use Carbon\CarbonImmutable; $tz = config('app.display_timezone'); @endphp
<div class="mx-auto max-w-6xl px-4 py-8 sm:px-6">
    <a href="{{ route('detailers.show', $this->business) }}" class="text-sm text-zinc-600 hover:text-zinc-900">&larr; {{ $this->business->name }}</a>
    <h1 class="mt-2 text-2xl font-semibold tracking-tight">Book {{ $this->service->name }}</h1>

    <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_22rem]">
        <form wire:submit="hold" class="space-y-6">
            {{-- Car --}}
            <section class="card p-5">
                <h2 class="font-semibold">Your car</h2>
                @if ($this->vehicles->isNotEmpty() && ! $addingVehicle)
                    <div class="mt-4 grid gap-2 sm:grid-cols-2">
                        @foreach ($this->vehicles as $vehicle)
                            @php $priced = $this->service->prices->contains('size_class', $vehicle->size_class); @endphp
                            <label wire:key="car-{{ $vehicle->id }}" class="flex cursor-pointer items-start gap-3 rounded-lg border border-zinc-300 p-3 has-checked:border-zinc-900 has-checked:ring-1 has-checked:ring-zinc-900 {{ $priced ? '' : 'opacity-60' }}">
                                <input type="radio" wire:model.live="vehicleId" value="{{ $vehicle->id }}" class="mt-0.5" @disabled(! $priced)>
                                <span class="text-sm">
                                    <span class="font-medium">{{ $vehicle->registration }}</span><br>
                                    <span class="text-zinc-500">{{ collect([$vehicle->description(), $vehicle->size_class->label()])->filter()->join(' · ') }}</span>
                                    @unless ($priced)<br><span class="text-zinc-500">Not a size they take</span>@endunless
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <button type="button" wire:click="$set('addingVehicle', true)" class="link mt-3 text-sm">Add another car</button>
                @else
                    <div class="mt-4 space-y-4">
                        <x-vehicle-fields />
                        <div class="flex gap-2">
                            <button type="button" wire:click="saveVehicle" class="btn btn-primary">Save car</button>
                            @if ($this->vehicles->isNotEmpty())
                                <button type="button" wire:click="$set('addingVehicle', false)" class="btn btn-secondary">Cancel</button>
                            @endif
                        </div>
                    </div>
                @endif
                @error('vehicleId') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
            </section>

            {{-- Where --}}
            <section class="card p-5">
                <h2 class="font-semibold">Where</h2>
                @if (count($this->modes()) > 1)
                    <div class="mt-4 grid gap-2 sm:grid-cols-2">
                        @foreach ($this->modes() as $option)
                            <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-zinc-300 p-3 has-checked:border-zinc-900 has-checked:ring-1 has-checked:ring-zinc-900">
                                <input type="radio" wire:model.live="mode" value="{{ $option->value }}" class="mt-0.5">
                                <span class="text-sm font-medium">{{ $option === ServiceMode::Mobile ? 'They come to me' : 'I take the car to their unit' }}</span>
                            </label>
                        @endforeach
                    </div>
                @endif
                @if ($mode === ServiceMode::Mobile->value)
                    <div class="mt-4 grid gap-3 sm:grid-cols-2">
                        <div class="sm:col-span-2">
                            <label for="addressLine1" class="label">Address where the car will be</label>
                            <input id="addressLine1" wire:model="addressLine1" class="input" autocomplete="address-line1" placeholder="House number and street">
                            @error('addressLine1') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-2">
                            <input wire:model="addressLine2" class="input" autocomplete="address-line2" placeholder="Flat, building (optional)" aria-label="Address line 2">
                        </div>
                        <div>
                            <label for="town" class="label">Town</label>
                            <input id="town" wire:model="town" class="input" autocomplete="address-level2">
                        </div>
                        <div>
                            <label for="postcode" class="label">Postcode</label>
                            <input id="postcode" wire:model="postcode" class="input uppercase" autocomplete="postal-code">
                            @error('postcode') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <p class="text-sm text-zinc-500 sm:col-span-2">They'll need somewhere to park next to the car. Most jobs need no water or power from you.</p>
                    </div>
                @elseif ($mode === ServiceMode::Unit->value)
                    <p class="mt-3 text-sm text-zinc-600">Their unit is in {{ Str::before($this->business->base_postcode, ' ') }}. You'll see the full address once it's booked.</p>
                @endif
                @error('mode') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
            </section>

            {{-- Extras --}}
            @if ($this->service->addOns->isNotEmpty())
                <section class="card p-5">
                    <h2 class="font-semibold">Extras</h2>
                    <div class="mt-4 space-y-2">
                        @foreach ($this->service->addOns as $addOn)
                            <label wire:key="addon-{{ $addOn->id }}" class="flex cursor-pointer items-center justify-between gap-3 rounded-lg border border-zinc-300 p-3 has-checked:border-zinc-900">
                                <span class="flex items-center gap-3 text-sm">
                                    <input type="checkbox" wire:model.live="addOnIds" value="{{ $addOn->id }}" class="rounded border-zinc-300">
                                    <span><span class="font-medium">{{ $addOn->name }}</span>@if ($addOn->description)<br><span class="text-zinc-500">{{ $addOn->description }}</span>@endif</span>
                                </span>
                                <span class="text-sm">+{{ Format::money($addOn->price_pence) }}</span>
                            </label>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Time --}}
            <section class="card p-5">
                <div class="flex items-center justify-between">
                    <h2 class="font-semibold">Date and time</h2>
                    @if ($this->quote && $mode)
                        <div class="flex gap-1">
                            <button type="button" wire:click="$set('week', {{ max(0, $week - 1) }})" class="btn btn-secondary px-3 py-1.5" @disabled($week === 0) aria-label="Earlier dates">&larr;</button>
                            <button type="button" wire:click="$set('week', {{ $week + 1 }})" class="btn btn-secondary px-3 py-1.5" @disabled($week >= 3) aria-label="Later dates">&rarr;</button>
                        </div>
                    @endif
                </div>

                @if (! $this->vehicle)
                    <p class="mt-3 text-sm text-zinc-600">Add your car first. The time a job takes depends on its size.</p>
                @elseif (! $mode)
                    <p class="mt-3 text-sm text-zinc-600">Choose where the job happens first.</p>
                @else
                    <div class="mt-4 grid grid-cols-7 gap-1.5" wire:loading.class="opacity-60" wire:target="week,mode,vehicleId,addOnIds">
                        @foreach ($this->days as $day => $starts)
                            @php $d = CarbonImmutable::parse($day, $tz); @endphp
                            <button type="button" wire:key="day-{{ $day }}" wire:click="$set('date', '{{ $day }}')" @disabled(empty($starts))
                                class="rounded-lg border px-1 py-2 text-center text-sm disabled:cursor-not-allowed disabled:border-zinc-100 disabled:text-zinc-300 {{ $date === $day ? 'border-zinc-900 bg-zinc-900 text-white' : 'border-zinc-300 hover:border-zinc-900' }}">
                                <span class="block text-xs">{{ $d->format('D') }}</span>
                                <span class="block font-semibold">{{ $d->format('j') }}</span>
                                <span class="block text-xs">{{ $d->format('M') }}</span>
                            </button>
                        @endforeach
                    </div>

                    @if ($date)
                        <div class="mt-5 space-y-4">
                            @forelse ($this->times as $part => $starts)
                                <div>
                                    <p class="text-sm font-medium text-zinc-500">{{ $part }}</p>
                                    <div class="mt-2 grid grid-cols-4 gap-2 sm:grid-cols-6">
                                        @foreach ($starts as $iso)
                                            <label wire:key="slot-{{ $iso }}" class="cursor-pointer rounded-lg border border-zinc-300 py-2 text-center text-sm has-checked:border-zinc-900 has-checked:bg-zinc-900 has-checked:text-white">
                                                <input type="radio" wire:model.live="startsAt" value="{{ $iso }}" class="sr-only">
                                                {{ CarbonImmutable::parse($iso)->setTimezone($tz)->format('H:i') }}
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @empty
                                <p class="text-sm text-zinc-600">No times left that day.</p>
                            @endforelse
                        </div>
                    @elseif (collect($this->days)->filter()->isEmpty())
                        <p class="mt-4 text-sm text-zinc-600">No free times in these two weeks. Try later dates.</p>
                    @else
                        <p class="mt-4 text-sm text-zinc-600">Pick a day.</p>
                    @endif
                @endif
                @error('startsAt') <p class="mt-3 text-sm text-red-600">{{ $message }}</p> @enderror
            </section>

            @if ($this->carOffer['show'])
                <section class="card p-5">
                    <h2 class="font-semibold">Courtesy car</h2>
                    <label class="mt-3 flex items-start gap-3 text-sm {{ $this->carOffer['available'] ? 'cursor-pointer' : 'opacity-60' }}">
                        <input type="checkbox" wire:model.live="courtesyCar" class="mt-0.5 rounded border-zinc-300" @disabled(! $this->carOffer['available'])>
                        <span>
                            <span class="font-medium">I need a car while mine is in, {{ Format::money(config('fleet.price_pence')) }}</span><br>
                            <span class="text-zinc-500">Ready at their unit {{ config('fleet.pickup_before_minutes') }} minutes before your slot. We hold a {{ Format::money(config('fleet.deposit_pence')) }} deposit on your card at pickup and release it when the car comes back as it left.</span>
                        </span>
                    </label>
                    @if ($this->carOffer['reason'] === 'needs-check')
                        <p class="mt-3 text-sm text-zinc-600">You need a driver check first. It takes a day. <a href="{{ route('driver-check') }}" class="link">Send your licence</a></p>
                    @elseif ($this->carOffer['reason'])
                        <p class="mt-3 text-sm text-zinc-600">{{ $this->carOffer['reason'] }}</p>
                    @endif
                </section>
            @endif

            <section class="card p-5">
                <label for="notes" class="label">Anything they should know? <span class="font-normal text-zinc-500">(optional)</span></label>
                <textarea id="notes" wire:model="notes" rows="3" class="input" placeholder="Parking, access, the state of the car"></textarea>
            </section>
        </form>

        {{-- Summary --}}
        <aside class="lg:sticky lg:top-6 lg:self-start">
            <div class="card p-5">
                <p class="text-sm text-zinc-500">{{ $this->business->name }}</p>
                <p class="font-semibold">{{ $this->service->name }}</p>

                @if ($this->quote)
                    <table class="mt-4 w-full text-sm">
                        <tbody>
                            @foreach ($this->quote->items as $item)
                                <tr><td class="py-1">{{ $item['name'] }}</td><td class="py-1 text-right">{{ Format::money($item['price_pence']) }}</td></tr>
                            @endforeach
                            @if ($courtesyCar)
                                <tr><td class="py-1">Courtesy car</td><td class="py-1 text-right">{{ Format::money(config('fleet.price_pence')) }}</td></tr>
                            @endif
                            <tr class="border-t border-zinc-200 font-semibold"><td class="pt-3">Total</td><td class="pt-3 text-right">{{ Format::money($this->quote->totalPence() + ($courtesyCar ? config('fleet.price_pence') : 0)) }}</td></tr>
                        </tbody>
                    </table>
                    <p class="mt-1 text-sm text-zinc-500">Takes about {{ Format::duration($this->quote->durationMin()) }}</p>
                @else
                    <p class="mt-3 text-sm text-zinc-600">Add your car to see the price.</p>
                @endif

                @if ($startsAt)
                    <p class="mt-4 rounded-lg bg-zinc-50 p-3 text-sm font-medium">{{ Format::when(CarbonImmutable::parse($startsAt)) }}</p>
                @endif

                @error('hold') <p class="mt-4 text-sm text-red-600">{{ $message }}</p> @enderror

                <button type="button" wire:click="hold" wire:loading.attr="disabled" class="btn btn-primary mt-5 w-full" @disabled(! $startsAt)>Hold this time</button>
                <p class="mt-2 text-center text-xs text-zinc-500">We keep it for {{ config('bookings.hold_minutes') }} minutes while you pay.</p>
            </div>
        </aside>
    </div>
</div>
