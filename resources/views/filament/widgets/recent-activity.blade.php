@php
    use App\Domain\Bookings\Enums\BookingStatus;
    use App\Filament\Resources\Bookings\BookingResource;
    use App\Support\Format;

    $iconFor = fn (BookingStatus $s) => match ($s) {
        BookingStatus::PendingPayment => 'heroicon-m-clock',
        BookingStatus::Confirmed => 'heroicon-m-check',
        BookingStatus::InProgress => 'heroicon-m-sparkles',
        BookingStatus::Completed => 'heroicon-m-check-badge',
        BookingStatus::PaidOut => 'heroicon-m-banknotes',
        BookingStatus::Disputed => 'heroicon-m-exclamation-triangle',
        BookingStatus::Expired => 'heroicon-m-minus',
        default => 'heroicon-m-x-mark',
    };
    $toneFor = fn (BookingStatus $s) => match ($s->color()) {
        'success' => 'bg-emerald-500',
        'info' => 'bg-sky-500',
        'warning' => 'bg-amber-500',
        'danger' => 'bg-rose-500',
        default => 'bg-gray-400 dark:bg-gray-600',
    };
@endphp
<x-filament-widgets::widget>
    <div class="esy-card overflow-hidden">
        <div class="flex items-center justify-between px-5 pt-5 pb-3">
            <div>
                <h2 class="text-[0.9375rem] font-semibold tracking-[-0.01em] text-gray-950 dark:text-white">Latest activity</h2>
                <p class="mt-0.5 text-[0.8125rem] text-gray-500 dark:text-gray-400">Every booking change, as it happens</p>
            </div>
            <span class="flex items-center gap-2 text-xs font-medium text-gray-500 dark:text-gray-400"><span class="esy-live"></span> Live</span>
        </div>

        @if ($events->isEmpty())
            <p class="px-5 pb-6 text-sm text-gray-500 dark:text-gray-400">Nothing yet. Booking changes show here.</p>
        @else
            <ul class="grid gap-x-8 px-5 pb-4 md:grid-cols-2">
                @foreach ($events as $event)
                    <li class="relative flex gap-3 py-2.5">
                        <span class="flex size-7 shrink-0 items-center justify-center rounded-full {{ $toneFor($event->to_status) }} text-white shadow-sm ring-4 ring-white dark:ring-[var(--color-night-2)]">
                            <x-filament::icon :icon="$iconFor($event->to_status)" class="size-3.5" />
                        </span>
                        <div class="min-w-0 flex-1 pt-0.5">
                            <p class="truncate text-sm text-gray-700 dark:text-gray-300">
                                <a href="{{ BookingResource::getUrl('view', ['record' => $event->booking]) }}" wire:navigate class="font-semibold text-gray-950 hover:underline dark:text-white">{{ $event->booking->reference }}</a>
                                {{ str($event->to_status->label())->lower() }}
                                <span class="text-gray-500 dark:text-gray-400">· {{ $event->booking->business?->name }}</span>
                            </p>
                            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                {{ $event->created_at->diffForHumans() }}@if ($event->actor) · by {{ $event->actor->name }}@endif
                            </p>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-filament-widgets::widget>
