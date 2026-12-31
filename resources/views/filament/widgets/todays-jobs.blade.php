@php
    use App\Domain\Accounts\Enums\ServiceMode;
    use App\Domain\Bookings\Enums\BookingStatus;
    use App\Filament\Resources\Bookings\BookingResource;
    use App\Filament\Support\Ui;
    use App\Support\Format;
@endphp
<x-filament-widgets::widget>
    <div class="esy-card h-full overflow-hidden">
        <div class="flex items-center justify-between gap-4 px-5 pt-5 pb-3">
            <div>
                <h2 class="text-[0.9375rem] font-semibold tracking-[-0.01em] text-gray-950 dark:text-white">Today across the marketplace</h2>
                <p class="mt-0.5 text-[0.8125rem] text-gray-500 dark:text-gray-400">{{ $jobs->count() }} {{ str('job')->plural($jobs->count()) }}, in time order</p>
            </div>
            <a href="{{ $allUrl }}" wire:navigate class="text-[0.8125rem] font-semibold text-primary-600 hover:text-primary-500 dark:text-primary-400">View all</a>
        </div>

        @if ($jobs->isEmpty())
            <div class="flex flex-col items-center px-6 pt-8 pb-12 text-center">
                <div class="flex size-12 items-center justify-center rounded-full bg-primary-50 ring-8 ring-primary-50/50 dark:bg-primary-400/10 dark:ring-primary-400/5">
                    <x-filament::icon icon="heroicon-o-sun" class="size-6 text-primary-600 dark:text-primary-400" />
                </div>
                <p class="mt-5 text-[0.9375rem] font-semibold text-gray-950 dark:text-white">No jobs today</p>
                <p class="mt-1 max-w-sm text-sm text-gray-500 dark:text-gray-400">
                    @if ($next)
                        Next up: {{ Format::when($next->starts_at) }} with {{ $next->business?->name }}.
                    @else
                        New bookings show here on the day.
                    @endif
                </p>
            </div>
        @else
            <ul class="divide-y divide-[var(--esy-line)] border-t border-[var(--esy-line)]">
                @foreach ($jobs as $job)
                    @php
                        $local = Format::local($job->starts_at);
                        $live = $job->status === BookingStatus::InProgress;
                        $service = $job->service?->name ?? 'Removed service';
                    @endphp
                    <li>
                        <a href="{{ BookingResource::getUrl('view', ['record' => $job]) }}" wire:navigate class="group flex items-center gap-4 px-5 py-3.5 transition hover:bg-primary-600/[0.035] dark:hover:bg-white/[0.03]">
                            <div class="w-14 shrink-0">
                                <p class="esy-num text-[0.9375rem] font-semibold text-gray-950 dark:text-white">{{ $local->format('H:i') }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">{{ Format::duration($job->duration_min) }}</p>
                            </div>
                            <span @class([
                                'h-10 w-[3px] shrink-0 rounded-full',
                                'bg-emerald-500' => in_array($job->status, [BookingStatus::Completed, BookingStatus::PaidOut]),
                                'bg-sky-500' => $job->status === BookingStatus::Confirmed,
                                'bg-amber-500' => $live || $job->status === BookingStatus::Disputed,
                            ])></span>
                            <div class="min-w-0 flex-1">
                                <div class="flex min-w-0 items-center gap-2">
                                    <p class="truncate text-sm font-semibold text-gray-950 dark:text-white">{{ $service }}</p>
                                    <span class="shrink-0">{{ Ui::plate($job->vehicle_registration) }}</span>
                                </div>
                                <div class="mt-1 flex min-w-0 items-center gap-1.5 text-[0.8125rem] text-gray-500 dark:text-gray-400">
                                    {{ Ui::avatar($job->business?->name, 18) }}
                                    <span class="truncate"><span class="font-medium text-gray-700 dark:text-gray-300">{{ $job->business?->name }}</span> · {{ $job->customer?->name }} · {{ $job->mode === ServiceMode::Mobile ? $job->postcode : ($job->station?->name ?? 'At the unit') }}</span>
                                </div>
                            </div>
                            <x-filament::badge :color="$job->status->color()" class="shrink-0">
                                {{ $job->status->label() }}
                            </x-filament::badge>
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-filament-widgets::widget>
