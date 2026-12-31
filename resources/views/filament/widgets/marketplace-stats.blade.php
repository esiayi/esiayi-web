@php use App\Filament\Support\Ui; @endphp
<x-filament-widgets::widget>
    <div class="grid gap-4 md:grid-cols-3">
        @foreach ($cards as $card)
            <div class="esy-card flex flex-col p-5">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <p class="text-[0.8125rem] font-medium text-gray-500 dark:text-gray-400">{{ $card['label'] }}</p>
                        <p class="esy-num mt-1.5 text-[1.875rem] font-semibold leading-none text-gray-950 dark:text-white">{{ $card['value'] }}</p>
                    </div>
                    @if ($card['change'] !== null)
                        <span @class([
                            'esy-num inline-flex items-center gap-0.5 rounded-full px-2 py-0.5 text-xs font-semibold',
                            'bg-emerald-50 text-emerald-700 dark:bg-emerald-400/10 dark:text-emerald-300' => $card['change'] >= 0,
                            'bg-rose-50 text-rose-700 dark:bg-rose-400/10 dark:text-rose-300' => $card['change'] < 0,
                        ])>
                            <x-filament::icon :icon="$card['change'] >= 0 ? 'heroicon-m-arrow-trending-up' : 'heroicon-m-arrow-trending-down'" class="size-3.5" />
                            {{ abs($card['change']) }}%
                        </span>
                    @elseif ($card['isNew'])
                        <span class="inline-flex rounded-full bg-sky-50 px-2 py-0.5 text-xs font-semibold text-sky-700 dark:bg-sky-400/10 dark:text-sky-300">New</span>
                    @endif
                </div>
                <div class="mt-4 h-10 w-full">
                    {{ Ui::sparkline($card['series'], $card['colour'], 320, 40) }}
                </div>
                <p class="mt-3 border-t border-[var(--esy-line)] pt-3 text-xs text-gray-500 dark:text-gray-400">
                    {{ $card['hint'] }}@if ($card['change'] !== null) · vs the 7 days before @endif
                </p>
            </div>
        @endforeach
    </div>
</x-filament-widgets::widget>
