@php
    use App\Domain\Accounts\Enums\ServiceMode;
    use App\Domain\Bookings\Enums\BookingStatus;
    use App\Filament\Partner\Resources\Bookings\BookingResource;
    use App\Filament\Support\Ui;
    use App\Support\Format;

    $today = now(config('app.display_timezone'))->startOfDay();
@endphp
<x-filament-widgets::widget>
    <div class="esy-card h-full overflow-hidden">
        <div class="flex items-center justify-between px-5 pt-5 pb-3">
            <h2 class="text-[0.9375rem] font-semibold tracking-[-0.01em] text-gray-950 dark:text-white">Coming up</h2>
            <a href="{{ $allUrl }}" wire:navigate class="text-[0.8125rem] font-semibold text-primary-600 hover:text-primary-500 dark:text-primary-400">All bookings</a>
        </div>

        @if ($jobs->isEmpty())
            <div class="flex flex-col items-center px-6 pt-6 pb-10 text-center">
                <x-filament::icon icon="heroicon-o-calendar" class="size-7 text-gray-300 dark:text-gray-600" />
                <p class="mt-3 text-sm font-semibold text-gray-950 dark:text-white">Nothing booked yet</p>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">New bookings appear here, and we email you each one.</p>
            </div>
        @else
            <ul class="space-y-2 px-3 pb-3">
                @foreach ($jobs as $job)
                    @php
                        $start = Format::local($job->starts_at);
                        $days = (int) $today->diffInDays($start->copy()->startOfDay(), false);
                        $day = match (true) { $days === 0 => 'Today', $days === 1 => 'Tomorrow', default => $start->format('D j M') };
                        $late = $job->status === BookingStatus::Confirmed && $job->starts_at->isPast();
                        $waiting = $job->pendingTopUp() !== null;
                    @endphp
                    <li>
                        <a href="{{ BookingResource::getUrl('view', ['record' => $job]) }}" wire:navigate @class([
                            'esy-card-link flex items-center gap-4 rounded-xl border border-[var(--esy-line)] border-l-4 bg-white py-3 pe-4 ps-3.5 dark:bg-white/[0.02]',
                            'border-l-amber-500' => $job->status === BookingStatus::InProgress || $waiting,
                            'border-l-sky-500' => $job->status === BookingStatus::Confirmed && ! $waiting,
                        ])>
                            <div class="w-[4.5rem] shrink-0">
                                <p class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $day }}</p>
                                <p class="esy-num text-[0.9375rem] font-semibold text-gray-950 dark:text-white">{{ $start->format('H:i') }}</p>
                            </div>
                            <div class="min-w-0 flex-1">
                                <p class="truncate text-sm font-semibold text-gray-950 dark:text-white">{{ $job->service?->parent?->name ?? $job->service?->name ?? 'Removed service' }}</p>
                                <div class="mt-1 flex min-w-0 items-center gap-2">
                                    <span class="shrink-0">{{ Ui::plate($job->vehicle_registration) }}</span>
                                    <span class="truncate text-[0.8125rem] text-gray-500 dark:text-gray-400">{{ str($job->customer?->name)->before(' ') }} · {{ $job->size_class->label() }} · {{ $job->mode === ServiceMode::Mobile ? $job->postcode : ($job->station?->name ?? 'At your unit') }}</span>
                                </div>
                            </div>
                            <div class="hidden shrink-0 text-right sm:block">
                                <p class="esy-num text-sm font-semibold text-gray-950 dark:text-white">{{ Format::money($job->detailer_share_pence) }}</p>
                                <p class="text-xs text-gray-500 dark:text-gray-400">you get</p>
                            </div>
                            @if ($late)
                                <x-filament::badge color="danger">Late</x-filament::badge>
                            @elseif ($waiting)
                                <x-filament::badge color="warning">Top-up due</x-filament::badge>
                            @else
                                <x-filament::badge :color="$job->status->color()">{{ $job->status->label() }}</x-filament::badge>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-filament-widgets::widget>
