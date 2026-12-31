@php
    use App\Domain\Bookings\Enums\BookingStatus;
    use App\Filament\Partner\Resources\Bookings\BookingResource;
    use App\Filament\Support\Ui;
    use App\Support\Format;

    $tone = fn (BookingStatus $s) => match ($s) {
        BookingStatus::PendingPayment => 'border border-dashed border-gray-300 bg-white/80 text-gray-500 dark:border-white/20 dark:bg-white/5 dark:text-gray-400',
        BookingStatus::InProgress => 'border-l-[3px] border-amber-500 bg-amber-50 text-amber-950 dark:bg-amber-400/15 dark:text-amber-100',
        BookingStatus::Completed, BookingStatus::PaidOut => 'border-l-[3px] border-emerald-500 bg-emerald-50 text-emerald-950 dark:bg-emerald-400/10 dark:text-emerald-100',
        BookingStatus::Disputed => 'border-l-[3px] border-rose-500 bg-rose-50 text-rose-950 dark:bg-rose-400/15 dark:text-rose-100',
        default => 'border-l-[3px] border-sky-500 bg-sky-50 text-sky-950 dark:bg-sky-400/15 dark:text-sky-100',
    };
    $gridHeight = count($hours) * $hourHeight;
@endphp
<x-filament-panels::page>
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <x-filament::button color="gray" size="sm" wire:click="today">Today</x-filament::button>
            <div class="flex">
                <x-filament::icon-button icon="heroicon-m-chevron-left" color="gray" wire:click="previous" label="Earlier" />
                <x-filament::icon-button icon="heroicon-m-chevron-right" color="gray" wire:click="next" label="Later" />
            </div>
            <h2 class="text-base font-semibold tracking-[-0.01em] text-gray-950 dark:text-white">{{ $title }}</h2>
            <span class="hidden text-sm text-gray-500 sm:inline dark:text-gray-400">· {{ $jobCount }} {{ str('job')->plural($jobCount) }} · {{ $earn }}</span>
        </div>
        <div class="flex items-center gap-2">
            @if ($allStations->count() > 1)
                <x-filament::input.wrapper class="w-40">
                    <x-filament::input.select wire:model.live="station">
                        <option value="">All vans and bays</option>
                        @foreach ($allStations as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}</option>
                        @endforeach
                    </x-filament::input.select>
                </x-filament::input.wrapper>
            @endif
            <div class="inline-flex rounded-[0.625rem] bg-gray-100 p-0.5 dark:bg-white/5">
                @foreach (['week' => 'Week', 'day' => 'Day'] as $value => $label)
                    <button type="button" wire:click="setMode('{{ $value }}')" @class([
                        'rounded-lg px-3 py-1.5 text-sm font-medium transition',
                        'bg-white text-gray-950 shadow-sm dark:bg-white/10 dark:text-white' => $this->mode === $value,
                        'text-gray-500 hover:text-gray-700 dark:text-gray-400' => $this->mode !== $value,
                    ])>{{ $label }}</button>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Phones: a list per day. --}}
    <div class="space-y-4 md:hidden">
        @foreach ($columns as $column)
            <div>
                <p @class(['mb-2 text-sm font-semibold', 'text-primary-600 dark:text-primary-400' => $column['isToday'], 'text-gray-950 dark:text-white' => ! $column['isToday']])>
                    {{ $column['isToday'] ? 'Today, ' : '' }}{{ $column['date']->format('l j M') }}
                </p>
                @forelse ($column['agenda'] as $booking)
                    <a href="{{ BookingResource::getUrl('view', ['record' => $booking]) }}" wire:navigate class="mb-2 flex items-center gap-3 rounded-xl px-3 py-2.5 {{ $tone($booking->status) }}">
                        <span class="esy-num w-12 shrink-0 text-sm font-semibold">{{ Format::local($booking->starts_at)->format('H:i') }}</span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate text-sm font-semibold">{{ $booking->service?->parent?->name ?? $booking->service?->name ?? 'Removed service' }}</span>
                            <span class="block truncate text-xs opacity-75">{{ $booking->status === BookingStatus::PendingPayment ? 'Held, waiting for payment' : str($booking->customer?->name)->before(' ').' · '.Format::duration($booking->duration_min) }}</span>
                        </span>
                        {{ Ui::plate($booking->vehicle_registration) }}
                    </a>
                @empty
                    @if ($column['off']->isEmpty())
                        <p class="rounded-xl border border-dashed border-[var(--esy-line-strong)] px-3 py-2.5 text-sm text-gray-400">No jobs</p>
                    @endif
                @endforelse
                @foreach ($column['off'] as $off)
                    <p class="mb-2 rounded-xl bg-gray-100 px-3 py-2.5 text-sm text-gray-600 dark:bg-white/5 dark:text-gray-300">{{ $off->reason ?: 'Time off' }} · {{ Format::local($off->starts_at)->format('D H:i') }} to {{ Format::local($off->ends_at)->format('D H:i') }}</p>
                @endforeach
            </div>
        @endforeach
    </div>

    {{-- Larger screens: the time grid. --}}
    <div class="esy-card hidden overflow-hidden md:block">
        <div class="grid border-b border-[var(--esy-line)]" style="grid-template-columns: 3.5rem repeat({{ $columns->count() }}, minmax(0, 1fr));">
            <div></div>
            @foreach ($columns as $column)
                <button type="button" wire:click="showDay('{{ $column['date']->toDateString() }}')" class="border-l border-[var(--esy-line)] px-3 py-2.5 text-left transition hover:bg-gray-50 dark:hover:bg-white/[0.03]">
                    <span class="block text-xs font-medium text-gray-500 dark:text-gray-400">{{ $column['date']->format('D') }}</span>
                    <span @class([
                        'esy-num mt-0.5 inline-flex size-7 items-center justify-center rounded-full text-sm font-semibold',
                        'bg-[var(--color-brand)] text-white' => $column['isToday'],
                        'text-gray-950 dark:text-white' => ! $column['isToday'],
                    ])>{{ $column['date']->format('j') }}</span>
                </button>
            @endforeach
        </div>

        @if ($byStation)
            <div class="grid border-b border-[var(--esy-line)] bg-gray-50/70 dark:bg-white/[0.015]" style="grid-template-columns: 3.5rem repeat({{ $columns->count() }}, minmax(0, 1fr));">
                <div></div>
                @foreach ($columns as $column)
                    <div class="flex border-l border-[var(--esy-line)]">
                        @foreach ($stations as $s)
                            <span class="flex-1 truncate px-1.5 py-1 text-center text-[0.6875rem] font-medium text-gray-500 dark:text-gray-400">{{ $s->name }}</span>
                        @endforeach
                    </div>
                @endforeach
            </div>
        @endif

        <div class="max-h-[70vh] overflow-y-auto">
            <div class="relative grid" style="grid-template-columns: 3.5rem repeat({{ $columns->count() }}, minmax(0, 1fr)); height: {{ $gridHeight }}px;">
                <div class="relative">
                    @foreach ($hours as $i => $hour)
                        <span class="esy-num absolute right-2 -translate-y-1/2 text-[0.6875rem] text-gray-400" style="top: {{ $i * $hourHeight }}px">{{ $i ? sprintf('%02d:00', $hour) : '' }}</span>
                    @endforeach
                </div>

                @foreach ($columns as $column)
                    <div @class(['relative border-l border-[var(--esy-line)]', 'bg-primary-50/30 dark:bg-primary-400/[0.03]' => $column['isToday']])>
                        @foreach ($hours as $i => $hour)
                            <div class="absolute inset-x-0 border-t border-[var(--esy-line)]" style="top: {{ $i * $hourHeight }}px"></div>
                        @endforeach

                        @foreach ($column['closed'] as $gap)
                            <div class="absolute bg-[repeating-linear-gradient(135deg,rgb(10_12_16/0.035)_0_6px,transparent_6px_12px)] dark:bg-[repeating-linear-gradient(135deg,rgb(255_255_255/0.03)_0_6px,transparent_6px_12px)]"
                                style="top: {{ $gap['top'] }}px; height: {{ $gap['height'] }}px; left: {{ $gap['left'] }}%; width: {{ $gap['width'] }}%"></div>
                        @endforeach

                        @foreach ($column['blocks'] as $block)
                            <div class="absolute p-0.5" style="top: {{ $block['top'] }}px; height: {{ $block['height'] }}px; left: {{ $block['left'] }}%; width: {{ $block['width'] }}%">
                                <div class="h-full overflow-hidden rounded-lg bg-gray-200/80 px-2 py-1 text-[0.6875rem] font-medium text-gray-600 dark:bg-white/10 dark:text-gray-300">{{ $block['reason'] }}</div>
                            </div>
                        @endforeach

                        @foreach ($column['events'] as $event)
                            @php $b = $event['booking']; @endphp
                            <a href="{{ $event['url'] }}" wire:navigate class="group absolute p-0.5" style="top: {{ $event['top'] }}px; height: {{ $event['height'] }}px; left: {{ $event['left'] }}%; width: {{ $event['width'] }}%" title="{{ $event['time'] }}">
                                <div class="h-full overflow-hidden rounded-lg px-2 py-1 shadow-sm transition group-hover:shadow-md {{ $tone($b->status) }}">
                                    <p class="esy-num truncate text-[0.6875rem] font-semibold opacity-80">{{ $event['time'] }}</p>
                                    <p class="truncate text-xs font-semibold">{{ $b->status === BookingStatus::PendingPayment ? 'Held' : ($b->service?->parent?->name ?? $b->service?->name ?? 'Job') }}</p>
                                    @if ($event['height'] > 64)
                                        <p class="mt-1">{{ Ui::plate($b->vehicle_registration) }}</p>
                                    @endif
                                    @if ($event['height'] > 96 && $b->customer)
                                        <p class="mt-1 truncate text-[0.6875rem] opacity-75">{{ str($b->customer->name)->before(' ') }}</p>
                                    @endif
                                </div>
                            </a>
                        @endforeach

                        @if ($column['nowTop'] !== null)
                            <div class="pointer-events-none absolute inset-x-0 z-10 flex items-center" style="top: {{ $column['nowTop'] }}px">
                                <span class="-ml-1 size-2 rounded-full bg-rose-500"></span>
                                <span class="h-0.5 flex-1 bg-rose-500"></span>
                            </div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-xs text-gray-500 dark:text-gray-400">
        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-sky-500"></span> Booked</span>
        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-amber-500"></span> In progress</span>
        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-emerald-500"></span> Done</span>
        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm border border-dashed border-gray-400"></span> Held, waiting for payment</span>
        <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm bg-[repeating-linear-gradient(135deg,rgb(10_12_16/0.2)_0_2px,transparent_2px_4px)]"></span> Not working</span>
    </div>
</x-filament-panels::page>
