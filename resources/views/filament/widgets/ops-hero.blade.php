<x-filament-widgets::widget>
    <div class="esy-hero px-6 py-7 sm:px-8 sm:py-8">
        <div class="relative flex flex-col gap-8 lg:flex-row lg:items-end lg:justify-between lg:gap-10">
            <div class="min-w-0 flex-1">
                <p class="flex items-center gap-2 text-[0.8125rem] font-medium text-white/60">
                    <span class="esy-live"></span>
                    Marketplace live · {{ $date }}
                </p>
                <h1 class="mt-3 text-[1.875rem] font-semibold leading-tight tracking-[-0.03em] sm:text-[2.25rem]">
                    {{ $greeting }}{{ $name ? ', '.$name : '' }}
                </h1>
                <p class="mt-2 text-[0.9375rem] leading-relaxed text-white/65">
                    @if ($jobsToday)
                        {{ $jobsToday }} {{ str('job')->plural($jobsToday) }} today{{ $inProgress ? ', '.$inProgress.' in progress right now' : '' }}.
                    @else
                        No jobs booked for today.
                    @endif
                    {{ $takenThisWeek }} taken in the last 7 days.
                </p>
                <div class="mt-6 flex flex-wrap gap-2.5">
                    <a href="{{ $todayUrl }}" wire:navigate class="inline-flex items-center gap-2 rounded-[0.625rem] bg-white px-3.5 py-2 text-sm font-semibold text-gray-950 shadow-sm transition hover:bg-white/90">
                        <x-filament::icon icon="heroicon-m-calendar-days" class="size-4" />
                        Today's jobs
                    </a>
                    @if ($reviewUrl)
                        <a href="{{ $reviewUrl }}" wire:navigate class="inline-flex items-center gap-2 rounded-[0.625rem] bg-white/10 px-3.5 py-2 text-sm font-semibold text-white ring-1 ring-white/15 transition hover:bg-white/15">
                            Review {{ $reviewCount }} {{ str('detailer')->plural($reviewCount) }}
                            <x-filament::icon icon="heroicon-m-arrow-right" class="size-4" />
                        </a>
                    @endif
                </div>
            </div>

            <div class="grid shrink-0 grid-cols-3 gap-2.5 lg:w-[27rem]">
                @foreach ($tiles as $tile)
                    <a href="{{ $tile['url'] }}" wire:navigate class="group rounded-xl bg-white/[0.06] px-3.5 py-3 ring-1 ring-white/10 backdrop-blur transition hover:bg-white/[0.09]">
                        <p class="truncate text-[0.6875rem] font-medium leading-4 text-white/55">{{ $tile['label'] }}</p>
                        <p @class(['esy-num mt-1.5 text-xl font-semibold', 'text-rose-300' => $tile['alert'] ?? false])>{{ $tile['value'] }}</p>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
