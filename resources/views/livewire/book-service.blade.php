@php
    use App\Support\Format;
    use App\Domain\Accounts\Enums\ServiceMode;
    use Carbon\CarbonImmutable;
    $tz = config('app.display_timezone');
    $total = $this->quote ? $this->quote->totalPence() + ($courtesyCar ? config('fleet.price_pence') : 0) : null;
    $reviews = $this->business->reviews()->visible();
    $reviewCount = (clone $reviews)->count();
    $base = $this->levelOptions->first();
    $hasLevels = $this->levelOptions->count() > 1;
    $i = 0;
    $nLevel = $hasLevels ? ++$i : null;
    $nCar = ++$i;
    $nWhere = ++$i;
    $nExtras = $this->addOns->isNotEmpty() ? ++$i : null;
    $nTime = ++$i;
@endphp
<div>
<x-hero-band :seed="$this->business->id * 7 + 3" :tint="['blue', 'graphite', 'pearl'][$this->business->id % 3]">
    <div class="container-page py-8 sm:py-10">
        <a href="{{ route('detailers.show', $this->business) }}" class="inline-flex items-center gap-1 text-sm font-semibold text-zinc-300 hover:text-white">
            <x-heroicon-m-chevron-left class="size-4" aria-hidden="true" /> {{ $this->business->name }}
        </a>
        <h1 class="display mt-3 text-4xl sm:text-5xl">Book {{ $base->name }}</h1>
    </div>
</x-hero-band>
<div class="container-page pt-10 pb-32 lg:pb-16">
    <div class="grid gap-12 lg:grid-cols-[1fr_380px]">
        <form wire:submit="hold">
            @if ($hasLevels)
                <x-step :n="$nLevel" title="Level" :done="true">
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($this->levelOptions as $level)
                            @php $levelPrice = $this->vehicle ? $level->prices->firstWhere('size_class', $this->vehicle->size_class) : null; @endphp
                            <label wire:key="level-{{ $level->id }}" class="option">
                                <input type="radio" wire:model.live="levelId" value="{{ $level->id }}" class="mt-1 accent-ink">
                                <span class="flex-1 text-[15px]">
                                    <span class="flex justify-between gap-3 font-semibold">
                                        <span>{{ $level->levelLabel() }}</span>
                                        <span>{{ $levelPrice ? Format::money($levelPrice->price_pence) : 'from '.Format::money($level->prices->min('price_pence')) }}</span>
                                    </span>
                                    @if ($level->description)<span class="mt-1 block text-sm text-zinc-500">{{ $level->description }}</span>@endif
                                    @if ($levelPrice)<span class="mt-1 block text-sm text-zinc-500">About {{ Format::duration($levelPrice->duration_min) }}</span>@endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                </x-step>
            @endif

            <x-step :n="$nCar" title="Your car" :done="(bool) $this->vehicle && ! $addingVehicle">
                @if ($this->vehicles->isNotEmpty() && ! $addingVehicle)
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($this->vehicles as $vehicle)
                            @php $priced = $this->service->prices->firstWhere('size_class', $vehicle->size_class); @endphp
                            <label wire:key="car-{{ $vehicle->id }}" class="option {{ $priced ? '' : 'cursor-not-allowed opacity-50' }}">
                                <input type="radio" wire:model.live="vehicleId" value="{{ $vehicle->id }}" class="mt-1 accent-ink" @disabled(! $priced)>
                                <span class="flex-1 text-[15px]">
                                    <span class="block font-semibold tracking-wide">{{ $vehicle->registration }}</span>
                                    <span class="block text-sm text-zinc-500">{{ collect([$vehicle->description(), $vehicle->sizeLabel()])->filter()->join(' · ') }}</span>
                                    <span class="mt-1 block text-sm {{ $priced ? 'font-semibold' : 'text-zinc-500' }}">{{ $priced ? Format::money($priced->price_pence).' · '.Format::duration($priced->duration_min) : 'Not a size they take' }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                    <button type="button" wire:click="$set('addingVehicle', true)" class="btn btn-ghost btn-sm mt-3 -ml-3.5"><x-heroicon-m-plus class="size-4" aria-hidden="true" /> {{ auth()->check() ? 'Add another car' : 'Use a different car' }}</button>
                @else
                    <x-vehicle-fields />
                    <div class="mt-5 flex gap-2">
                        <button type="button" wire:click="saveVehicle" class="btn btn-primary">Save car</button>
                        @if ($this->vehicles->isNotEmpty())
                            <button type="button" wire:click="$set('addingVehicle', false)" class="btn btn-secondary">Cancel</button>
                        @endif
                    </div>
                @endif
                @error('vehicleId') <p class="error">{{ $message }}</p> @enderror
            </x-step>

            <x-step :n="$nWhere" title="Where" :done="$mode === ServiceMode::Unit->value || ($mode === ServiceMode::Mobile->value && $addressLine1 && $postcode)">
                @if (count($this->modes()) > 1)
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach ($this->modes() as $option)
                            <label class="option">
                                <input type="radio" wire:model.live="mode" value="{{ $option->value }}" class="mt-1 accent-ink">
                                <span class="text-[15px]">
                                    <span class="block font-semibold">{{ $option === ServiceMode::Mobile ? 'They come to me' : 'I take it to their unit' }}</span>
                                    <span class="block text-sm text-zinc-500">{{ $option === ServiceMode::Mobile ? 'At home or work, wherever the car is' : 'Their unit in '.Str::before($this->business->base_postcode, ' ') }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                @endif
                @if ($mode === ServiceMode::Mobile->value)
                    <div class="mt-5 grid gap-4 sm:grid-cols-6">
                        <div class="sm:col-span-6">
                            <label for="addressLine1" class="label">Address where the car will be</label>
                            <input id="addressLine1" wire:model.blur="addressLine1" class="input" autocomplete="address-line1" placeholder="House number and street">
                            @error('addressLine1') <p class="error">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-6">
                            <input wire:model="addressLine2" class="input" autocomplete="address-line2" placeholder="Flat or building (optional)" aria-label="Address line 2">
                        </div>
                        <div class="sm:col-span-4">
                            <label for="town" class="label">Town</label>
                            <input id="town" wire:model="town" class="input" autocomplete="address-level2">
                        </div>
                        <div class="sm:col-span-2">
                            <label for="postcode" class="label">Postcode</label>
                            <input id="postcode" wire:model.blur="postcode" class="input uppercase" autocomplete="postal-code">
                            @error('postcode') <p class="error">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <p class="hint flex items-start gap-2"><x-heroicon-m-information-circle class="mt-0.5 size-4 shrink-0" aria-hidden="true" /> They'll need to park next to the car. Most bring their own water and power.</p>
                @elseif ($mode === ServiceMode::Unit->value && count($this->modes()) === 1)
                    <p class="text-[15px] text-zinc-600">At their unit in {{ Str::before($this->business->base_postcode, ' ') }}. You'll get the full address once you've paid.</p>
                @endif
                @error('mode') <p class="error">{{ $message }}</p> @enderror
            </x-step>

            @if ($this->addOns->isNotEmpty())
                <x-step :n="$nExtras" title="Extras" :done="$addOnIds !== []" optional>
                    <div class="space-y-3">
                        @foreach ($this->addOns as $addOn)
                            <label wire:key="addon-{{ $addOn->id }}" class="option items-center">
                                <input type="checkbox" wire:model.live="addOnIds" value="{{ $addOn->id }}" class="accent-ink">
                                <span class="flex-1 text-[15px]"><span class="font-semibold">{{ $addOn->name }}</span>@if ($addOn->description)<span class="block text-sm text-zinc-500">{{ $addOn->description }}</span>@endif</span>
                                <span class="text-[15px] font-semibold">+{{ Format::money($addOn->price_pence) }}</span>
                            </label>
                        @endforeach
                    </div>
                </x-step>
            @endif

            <x-step :n="$nTime" title="Date and time" :done="(bool) $startsAt">
                @if (! $this->vehicle)
                    <p class="text-[15px] text-zinc-600">Add your car first. How long the job takes depends on its size.</p>
                @elseif (! $mode)
                    <p class="text-[15px] text-zinc-600">Choose where the job happens first.</p>
                @else
                    @php
                        $firstDay = array_key_first($this->days) ? CarbonImmutable::parse(array_key_first($this->days), $tz) : null;
                        $lastDay = array_key_last($this->days) ? CarbonImmutable::parse(array_key_last($this->days), $tz) : null;
                        $monthLabel = match (true) {
                            ! $firstDay => '',
                            $firstDay->isSameMonth($lastDay) => $firstDay->format('F Y'),
                            $firstDay->isSameYear($lastDay) => $firstDay->format('M').' to '.$lastDay->format('M Y'),
                            default => $firstDay->format('M Y').' to '.$lastDay->format('M Y'),
                        };
                    @endphp
                    <div class="flex items-center justify-between">
                        <p class="font-semibold">{{ $monthLabel }}</p>
                        <div class="flex gap-2">
                            <button type="button" wire:click="$set('week', {{ max(0, $week - 1) }})" class="flex size-9 items-center justify-center rounded-full border border-zinc-300 hover:border-ink disabled:opacity-30" @disabled($week === 0) aria-label="Earlier dates"><x-heroicon-m-chevron-left class="size-5" /></button>
                            <button type="button" wire:click="$set('week', {{ $week + 1 }})" class="flex size-9 items-center justify-center rounded-full border border-zinc-300 hover:border-ink disabled:opacity-30" @disabled($week >= 3) aria-label="Later dates"><x-heroicon-m-chevron-right class="size-5" /></button>
                        </div>
                    </div>
                    <div class="-mx-5 mt-4 flex snap-x gap-2 overflow-x-auto px-5 pb-2 sm:mx-0 sm:grid sm:grid-cols-7 sm:overflow-visible sm:px-0" wire:loading.class="opacity-50" wire:target="week,mode,vehicleId,addOnIds">
                        @foreach ($this->days as $day => $starts)
                            @php $d = CarbonImmutable::parse($day, $tz); $selected = $date === $day; @endphp
                            <button type="button" wire:key="day-{{ $day }}" wire:click="$set('date', '{{ $day }}')" @disabled(empty($starts)) aria-pressed="{{ $selected ? 'true' : 'false' }}"
                                    class="flex w-16 shrink-0 snap-start flex-col items-center rounded-xl border py-2.5 transition sm:w-auto {{ $selected ? 'border-ink bg-ink text-white' : 'border-zinc-300 hover:border-ink' }} disabled:cursor-not-allowed disabled:border-zinc-100 disabled:text-zinc-300">
                                <span class="text-xs font-medium">{{ $d->isToday() ? 'Today' : $d->format('D') }}</span>
                                <span class="text-lg font-semibold">{{ $d->format('j') }}</span>
                                <span class="h-4 text-[11px] {{ $selected ? 'text-zinc-300' : 'text-zinc-500' }}">{{ empty($starts) ? 'Full' : '' }}</span>
                            </button>
                        @endforeach
                    </div>

                    @if ($date)
                        <div class="mt-6 space-y-5">
                            @forelse ($this->times as $part => $starts)
                                <div>
                                    <p class="text-sm font-semibold text-zinc-500">{{ $part }}</p>
                                    <div class="mt-2 grid grid-cols-3 gap-2 sm:grid-cols-5">
                                        @foreach ($starts as $iso)
                                            <label wire:key="slot-{{ $iso }}" class="flex h-11 cursor-pointer items-center justify-center rounded-lg border border-zinc-300 text-[15px] font-medium transition hover:border-ink has-checked:border-ink has-checked:bg-ink has-checked:text-white">
                                                <input type="radio" wire:model.live="startsAt" value="{{ $iso }}" class="sr-only">
                                                {{ CarbonImmutable::parse($iso)->setTimezone($tz)->format('H:i') }}
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            @empty
                                <p class="text-[15px] text-zinc-600">No times left that day.</p>
                            @endforelse
                        </div>
                    @elseif (collect($this->days)->filter()->isEmpty())
                        <p class="mt-5 text-[15px] text-zinc-600">No free times in these two weeks. Try later dates.</p>
                    @else
                        <p class="mt-5 text-[15px] text-zinc-600">Pick a day to see times.</p>
                    @endif
                @endif
                @error('startsAt') <p class="error">{{ $message }}</p> @enderror
            </x-step>

            @if ($this->carOffer['show'])
                <x-step n="+" title="Courtesy car" :done="$courtesyCar" optional>
                    <label class="option {{ $this->carOffer['available'] ? '' : 'cursor-not-allowed opacity-60' }}">
                        <input type="checkbox" wire:model.live="courtesyCar" class="mt-1 accent-ink" @disabled(! $this->carOffer['available'])>
                        <span class="flex-1 text-[15px]">
                            <span class="flex justify-between gap-4 font-semibold"><span>I need a car while mine is in</span><span>+{{ Format::money(config('fleet.price_pence')) }}</span></span>
                            <span class="mt-1 block text-sm text-zinc-500">Ready at their unit {{ config('fleet.pickup_before_minutes') }} minutes before your slot. We hold a {{ Format::money(config('fleet.deposit_pence')) }} deposit on your card at pickup and release it when the car comes back as it left.</span>
                        </span>
                    </label>
                    @if ($this->carOffer['reason'] === 'needs-account')
                        <p class="hint">A courtesy car needs a driver check, which takes about a day. Book now and send your licence once you've created your account.</p>
                    @elseif ($this->carOffer['reason'] === 'needs-check')
                        <p class="hint">You need a driver check first. It takes about a day. <a href="{{ route('driver-check') }}" class="link">Send your licence</a></p>
                    @elseif ($this->carOffer['reason'])
                        <p class="hint">{{ $this->carOffer['reason'] }}</p>
                    @endif
                </x-step>
            @endif

            <x-step n="+" title="Anything they should know?" optional>
                <label for="notes" class="sr-only">Notes for the detailer</label>
                <textarea id="notes" wire:model="notes" rows="3" class="input" placeholder="Parking, access codes, the state of the car"></textarea>
                <label for="phone" class="mt-5 block text-sm font-semibold">Mobile number <span class="font-normal text-zinc-500">for texts on the day, like when they're on the way</span></label>
                <input id="phone" type="tel" inputmode="tel" autocomplete="tel" wire:model="phone" class="input mt-2" placeholder="07700 900123">
                @error('phone') <p class="error">{{ $message }}</p> @enderror
            </x-step>
        </form>

        {{-- Summary --}}
        <aside class="hidden lg:block lg:sticky lg:top-24 lg:self-start">
            <div class="card p-6 shadow-[0_6px_24px_rgba(0,0,0,0.06)]">
                <div class="flex gap-4 border-b border-zinc-200 pb-5">
                    <x-monogram :business="$this->business" class="size-16 text-lg" />
                    <div>
                        <p class="font-semibold">{{ $this->service->name }}</p>
                        <p class="text-sm text-zinc-600">{{ $this->business->name }}</p>
                        <x-stars :rating="(clone $reviews)->avg('rating')" :count="$reviewCount" class="mt-1" />
                    </div>
                </div>

                @if ($startsAt)
                    <div class="border-b border-zinc-200 py-5">
                        <p class="text-sm font-semibold">When</p>
                        <p class="text-[15px] text-zinc-600">{{ Format::when(CarbonImmutable::parse($startsAt)) }}@if ($this->quote) · {{ Format::duration($this->quote->durationMin()) }}@endif</p>
                    </div>
                @endif

                @if ($this->quote)
                    <table class="mt-5 w-full text-[15px]">
                        <tbody>
                            @foreach ($this->quote->items as $item)
                                <tr><td class="py-1 text-zinc-600">{{ $item['name'] }}</td><td class="py-1 text-right">{{ Format::money($item['price_pence']) }}</td></tr>
                            @endforeach
                            @if ($courtesyCar)
                                <tr><td class="py-1 text-zinc-600">Courtesy car</td><td class="py-1 text-right">{{ Format::money(config('fleet.price_pence')) }}</td></tr>
                            @endif
                            <tr class="border-t border-zinc-200 font-semibold"><td class="pt-4">Total</td><td class="pt-4 text-right">{{ Format::money($total) }}</td></tr>
                        </tbody>
                    </table>
                @else
                    <p class="mt-5 text-[15px] text-zinc-600">Add your car to see the price.</p>
                @endif

                @error('hold') <p class="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ $message }}</p> @enderror

                <button type="button" wire:click="hold" wire:loading.attr="disabled" wire:target="hold" class="btn btn-primary mt-6 h-12 w-full text-base" @disabled(! $startsAt)>
                    <span wire:loading.remove wire:target="hold">Hold this time</span>
                    <span wire:loading wire:target="hold">Holding…</span>
                </button>
                <p class="mt-3 text-center text-sm text-zinc-500">We keep it for {{ config('bookings.hold_minutes') }} minutes while you pay.@guest Next you'll create an account or sign in.@endguest</p>
                @if ($startsAt)
                    <p class="mt-1 text-center text-sm text-zinc-500">{{ App\Domain\Bookings\Support\CancellationPolicy::describeFor(CarbonImmutable::parse($startsAt)) }}</p>
                @endif
            </div>
        </aside>
    </div>

    @if ($needsAccount)
        <div class="fixed inset-0 z-50 flex items-end justify-center bg-black/50 p-4 sm:items-center" role="dialog" aria-modal="true" aria-labelledby="account-title"
             x-data x-on:keydown.escape.window="$wire.set('needsAccount', false)">
            <div class="max-h-[90vh] w-full max-w-md overflow-y-auto rounded-2xl bg-white p-6 shadow-2xl" x-trap.noscroll="true">
                <div class="flex items-start justify-between gap-4">
                    <div>
                        <h2 id="account-title" class="text-xl font-semibold tracking-tight">Almost there</h2>
                        <p class="mt-1 text-[15px] text-zinc-600">
                            {{ $this->service->name }} with {{ $this->business->name }}@if ($startsAt), {{ Format::when(CarbonImmutable::parse($startsAt)) }}@endif.
                            Create an account or sign in and we'll hold this time for you.
                        </p>
                    </div>
                    <button type="button" wire:click="$set('needsAccount', false)" class="-mt-1 -mr-2 flex size-9 shrink-0 items-center justify-center rounded-full hover:bg-zinc-100" aria-label="Close"><x-heroicon-m-x-mark class="size-5" /></button>
                </div>

                <div class="mt-5 grid grid-cols-2 rounded-lg bg-zinc-100 p-1 text-sm font-semibold" role="tablist">
                    <button type="button" role="tab" wire:click="$set('accountMode', 'new')" aria-selected="{{ $accountMode === 'new' ? 'true' : 'false' }}" class="rounded-md py-2 {{ $accountMode === 'new' ? 'bg-white shadow-sm' : 'text-zinc-600' }}">I'm new here</button>
                    <button type="button" role="tab" wire:click="$set('accountMode', 'existing')" aria-selected="{{ $accountMode === 'existing' ? 'true' : 'false' }}" class="rounded-md py-2 {{ $accountMode === 'existing' ? 'bg-white shadow-sm' : 'text-zinc-600' }}">I have an account</button>
                </div>

                <form wire:submit="{{ $accountMode === 'new' ? 'createAccountAndHold' : 'signInAndHold' }}" class="mt-5 space-y-4">
                    @if ($accountMode === 'new')
                        <div>
                            <label for="acc-name" class="label">Name</label>
                            <input id="acc-name" wire:model="account.name" class="input" autocomplete="name">
                            @error('account.name') <p class="error">{{ $message }}</p> @enderror
                        </div>
                    @endif
                    <div>
                        <label for="acc-email" class="label">Email</label>
                        <input id="acc-email" type="email" wire:model="account.email" class="input" autocomplete="email">
                        @error('account.email') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="acc-password" class="label">Password</label>
                        <div class="relative" x-data="{ show: false }">
                            <input id="acc-password" type="password" x-bind:type="show ? 'text' : 'password'" wire:model="account.password" class="input pr-12" autocomplete="{{ $accountMode === 'new' ? 'new-password' : 'current-password' }}">
                            <button type="button" x-on:click="show = ! show" x-bind:aria-label="show ? 'Hide password' : 'Show password'" aria-label="Show password" class="absolute inset-y-0 right-0 flex w-12 items-center justify-center rounded-r-lg text-zinc-500 hover:text-ink">
                                <x-heroicon-o-eye class="size-5" x-show="! show" aria-hidden="true" />
                                <x-heroicon-o-eye-slash class="size-5" x-show="show" x-cloak aria-hidden="true" />
                            </button>
                        </div>
                        @if ($accountMode === 'new')<p class="hint">At least 8 characters.</p>@endif
                        @error('account.password') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    @if ($accountMode === 'new')
                        <label class="flex items-start gap-3 text-sm text-zinc-700">
                            <input type="checkbox" wire:model="account.terms" class="mt-0.5 accent-ink">
                            <span>I'm 18 or over and agree to the <a href="{{ route('legal.terms') }}" class="link" target="_blank">customer terms</a>. The <a href="{{ route('legal.privacy') }}" class="link" target="_blank">privacy policy</a> explains how we use your information.</span>
                        </label>
                        @error('account.terms') <p class="error">{{ $message }}</p> @enderror
                    @else
                        <a href="{{ route('password.request') }}" class="link text-sm" target="_blank">Forgot password?</a>
                    @endif
                    @error('hold') <p class="rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ $message }}</p> @enderror
                    @error('startsAt') <p class="rounded-lg bg-red-50 p-3 text-sm text-red-700">{{ $message }}</p> @enderror
                    <button class="btn btn-primary h-12 w-full text-base" wire:loading.attr="disabled">
                        <span wire:loading.remove wire:target="createAccountAndHold,signInAndHold">{{ $accountMode === 'new' ? 'Create account and hold this time' : 'Sign in and hold this time' }}</span>
                        <span wire:loading wire:target="createAccountAndHold,signInAndHold">Holding your time…</span>
                    </button>
                </form>
            </div>
        </div>
    @endif

    {{-- Phones: total and the button stay in reach. --}}
    <div class="fixed inset-x-0 bottom-0 z-30 border-t border-zinc-200 bg-white px-5 pt-3 pb-[max(0.75rem,env(safe-area-inset-bottom))] lg:hidden">
        @error('hold') <p class="mb-2 text-sm text-red-700">{{ $message }}</p> @enderror
        <div class="flex items-center justify-between gap-4">
            <div>
                <p class="text-lg font-semibold">{{ $total ? Format::money($total) : 'Add your car' }}</p>
                <p class="text-sm text-zinc-600">{{ $startsAt ? Format::when(CarbonImmutable::parse($startsAt)) : 'Pick a time' }}</p>
            </div>
            <button type="button" wire:click="hold" wire:loading.attr="disabled" wire:target="hold" class="btn btn-primary h-12" @disabled(! $startsAt)>Hold this time</button>
        </div>
    </div>
</div>
</div>
