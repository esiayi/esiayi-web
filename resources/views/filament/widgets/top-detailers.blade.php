@php
    use App\Filament\Support\Ui;
    use App\Support\Format;
@endphp
<x-filament-widgets::widget>
    <div class="esy-card flex h-full flex-col overflow-hidden">
        <div class="px-5 pt-5 pb-3">
            <h2 class="text-[0.9375rem] font-semibold tracking-[-0.01em] text-gray-950 dark:text-white">Top detailers</h2>
            <p class="mt-0.5 text-[0.8125rem] text-gray-500 dark:text-gray-400">By sales, last 30 days</p>
        </div>

        @if ($detailers->isEmpty())
            <div class="flex flex-1 flex-col items-center justify-center px-6 pb-10 text-center">
                <x-filament::icon icon="heroicon-o-trophy" class="size-7 text-gray-300 dark:text-gray-600" />
                <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">Rankings appear after the first jobs.</p>
            </div>
        @else
            <ol class="flex-1 space-y-1 px-3 pb-4">
                @foreach ($detailers as $detailer)
                    <li>
                        <a href="{{ $urlFor($detailer) }}" wire:navigate class="flex items-center gap-3 rounded-xl px-2 py-2.5 transition hover:bg-gray-50 dark:hover:bg-white/[0.03]">
                            <span class="esy-num w-4 text-center text-xs font-semibold text-gray-400">{{ $loop->iteration }}</span>
                            {{ Ui::avatar($detailer->name, 32) }}
                            <div class="min-w-0 flex-1">
                                <div class="flex items-baseline justify-between gap-2">
                                    <p class="truncate text-sm font-semibold text-gray-950 dark:text-white">{{ $detailer->name }}</p>
                                    <p class="esy-num text-sm font-semibold text-gray-950 dark:text-white">{{ Format::money((int) $detailer->sales) }}</p>
                                </div>
                                <div class="mt-1.5 h-1 overflow-hidden rounded-full bg-gray-100 dark:bg-white/5">
                                    <div class="h-full rounded-full bg-primary-500" style="width: {{ max(4, round($detailer->sales / $max * 100)) }}%"></div>
                                </div>
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">
                                    {{ $detailer->jobs }} {{ str('job')->plural($detailer->jobs) }}@if ($detailer->rating) · ★ {{ number_format($detailer->rating, 1) }}@endif
                                </p>
                            </div>
                        </a>
                    </li>
                @endforeach
            </ol>
        @endif
    </div>
</x-filament-widgets::widget>
