@php use App\Filament\Support\Ui; @endphp
<x-filament-widgets::widget>
    <div class="space-y-4">
        @foreach ($banners as $banner)
            <div @class([
                'flex flex-col gap-3 rounded-xl px-4 py-3 ring-1 sm:flex-row sm:items-center sm:justify-between',
                'bg-amber-50 text-amber-900 ring-amber-200 dark:bg-amber-400/10 dark:text-amber-200 dark:ring-amber-400/20' => $banner['tone'] === 'amber',
                'bg-rose-50 text-rose-900 ring-rose-200 dark:bg-rose-400/10 dark:text-rose-200 dark:ring-rose-400/20' => $banner['tone'] === 'rose',
            ])>
                <p class="flex items-start gap-2.5 text-sm font-medium">
                    <x-filament::icon icon="heroicon-m-exclamation-triangle" class="mt-0.5 size-4 shrink-0" />
                    {{ $banner['text'] }}
                </p>
                <a href="{{ $banner['url'] }}" wire:navigate class="shrink-0 rounded-lg bg-white px-3 py-1.5 text-center text-sm font-semibold text-gray-950 shadow-sm ring-1 ring-black/5 hover:bg-gray-50">{{ $banner['action'] }}</a>
            </div>
        @endforeach

        <div>
            <p class="text-[0.8125rem] font-medium text-gray-500 dark:text-gray-400">{{ $date }}</p>
            <h1 class="mt-1 text-[1.75rem] font-semibold leading-tight tracking-[-0.025em] text-gray-950 sm:text-[2rem] dark:text-white">
                {{ $greeting }}{{ $name ? ', '.$name : '' }}
            </h1>
            <p class="mt-1 text-[0.9375rem] text-gray-600 dark:text-gray-300">
                @if (! $ready)
                    {{ $stepsDone }} of {{ $stepsTotal }} setup steps done. Finish the rest and customers can book you.
                @elseif ($jobsToday)
                    {{ $jobsToday }} {{ str('job')->plural($jobsToday) }} today · <span class="font-semibold text-gray-950 dark:text-white">{{ $earnToday }}</span> to earn
                @else
                    No jobs today.
                @endif
            </p>
        </div>

        @if ($next)
            <div class="esy-hero p-5 sm:p-7">
                <div class="relative">
                    <div class="flex items-center justify-between gap-3">
                        <span class="inline-flex items-center gap-2 rounded-full bg-white/10 px-2.5 py-1 text-xs font-semibold ring-1 ring-white/15">
                            @if ($next['status'] === \App\Domain\Bookings\Enums\BookingStatus::InProgress)
                                <span class="esy-live"></span> In progress
                            @else
                                Next job
                            @endif
                        </span>
                        <span @class(['text-[0.8125rem] font-semibold', 'text-amber-300' => $next['late'], 'text-white/70' => ! $next['late']])>{{ $next['when'] }}</span>
                    </div>

                    <div class="mt-5 grid gap-6 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-end">
                        <div class="min-w-0">
                            <p class="esy-display text-[3.25rem] sm:text-[4rem]">
                                {{ $next['start'] }}<span class="ms-2 text-[1.5rem] text-white/45 sm:text-[1.75rem]">to {{ $next['end'] }}</span>
                            </p>
                            <div class="mt-4 flex flex-wrap items-center gap-3">
                                {{ Ui::plate($next['plate'], large: true) }}
                                <div class="min-w-0">
                                    <p class="text-[0.9375rem] font-semibold">{{ $next['service'] }}@if ($next['level']) <span class="font-medium text-white/60">· {{ $next['level'] }}</span>@endif</p>
                                    <p class="text-sm text-white/60">{{ $next['customer'] }}@if ($next['car']) · {{ $next['car'] }}@endif</p>
                                </div>
                            </div>
                            @if ($next['addOns'])
                                <div class="mt-3 flex flex-wrap gap-1.5">
                                    @foreach ($next['addOns'] as $addOn)
                                        <span class="rounded-full bg-white/10 px-2.5 py-0.5 text-xs font-medium text-white/80 ring-1 ring-white/10">+ {{ $addOn }}</span>
                                    @endforeach
                                </div>
                            @endif
                            <p class="mt-4 flex items-start gap-2 text-sm text-white/75">
                                <x-filament::icon :icon="$next['mobile'] ? 'heroicon-m-map-pin' : 'heroicon-m-building-storefront'" class="mt-0.5 size-4 shrink-0 text-[var(--color-brand-bright)]" />
                                <span>{{ $next['place'] }}</span>
                            </p>
                            @if ($next['mobile'])
                                <div class="mt-3 flex flex-wrap gap-2">
                                    <a href="{{ $next['directions'] }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-3 py-1.5 text-xs font-semibold ring-1 ring-white/15 hover:bg-white/15">
                                        <x-filament::icon icon="heroicon-m-map" class="size-3.5" /> Directions
                                    </a>
                                    <a href="{{ $next['waze'] }}" target="_blank" rel="noopener" class="inline-flex items-center gap-1.5 rounded-lg bg-white/10 px-3 py-1.5 text-xs font-semibold ring-1 ring-white/15 hover:bg-white/15">Waze</a>
                                </div>
                            @endif
                        </div>

                        <div class="flex flex-col gap-3 lg:w-72">
                            <div class="flex items-baseline justify-between gap-3 rounded-xl bg-white/[0.06] px-4 py-3 ring-1 ring-white/10">
                                <span class="text-sm text-white/60">You get</span>
                                <span class="esy-num text-2xl font-semibold">{{ $next['youGet'] }}</span>
                            </div>
                            <a href="{{ $next['url'] }}" wire:navigate class="flex items-center justify-center gap-2 rounded-xl bg-[var(--color-brand)] px-4 py-3 text-[0.9375rem] font-semibold text-white shadow-lg shadow-sky-950/40 transition hover:brightness-110">
                                {{ $next['action'] }}
                                <x-filament::icon icon="heroicon-m-arrow-right" class="size-4" />
                            </a>
                            <div class="flex items-center justify-between gap-2 text-xs text-white/55">
                                <span>{{ $next['hint'] }}</span>
                                @if ($next['phone'])
                                    <a href="tel:{{ preg_replace('/[^0-9+]/', '', $next['phone']) }}" class="inline-flex shrink-0 items-center gap-1 font-semibold text-white/80 hover:text-white">
                                        <x-filament::icon icon="heroicon-m-phone" class="size-3.5" /> Call
                                    </a>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @elseif ($ready)
            <div class="esy-card flex flex-col items-center px-6 py-10 text-center">
                <div class="flex size-14 items-center justify-center rounded-full bg-primary-50 ring-8 ring-primary-50/50 dark:bg-primary-400/10 dark:ring-primary-400/5">
                    <x-filament::icon icon="heroicon-o-calendar-days" class="size-7 text-primary-600 dark:text-primary-400" />
                </div>
                <p class="mt-5 text-base font-semibold text-gray-950 dark:text-white">Nothing booked yet</p>
                <p class="mt-1 max-w-md text-sm text-gray-500 dark:text-gray-400">Share your booking link below to fill your diary. We email you every new booking.</p>
            </div>
        @endif
    </div>
</x-filament-widgets::widget>
