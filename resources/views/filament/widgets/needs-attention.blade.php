<x-filament-widgets::widget>
    <div class="esy-card flex h-full flex-col overflow-hidden">
        <div class="flex items-center justify-between px-5 pt-5 pb-3">
            <h2 class="text-[0.9375rem] font-semibold tracking-[-0.01em] text-gray-950 dark:text-white">Needs attention</h2>
            @if ($total)
                <span class="esy-num inline-flex h-5 min-w-5 items-center justify-center rounded-full bg-gray-950 px-1.5 text-[0.6875rem] font-semibold text-white dark:bg-white dark:text-gray-950">{{ $total }}</span>
            @endif
        </div>

        @if ($items->isEmpty())
            <div class="flex flex-1 flex-col items-center justify-center px-6 pt-6 pb-10 text-center">
                <div class="flex size-12 items-center justify-center rounded-full bg-emerald-50 ring-8 ring-emerald-50/50 dark:bg-emerald-400/10 dark:ring-emerald-400/5">
                    <x-filament::icon icon="heroicon-o-check" class="size-6 text-emerald-600 dark:text-emerald-400" />
                </div>
                <p class="mt-5 text-[0.9375rem] font-semibold text-gray-950 dark:text-white">All clear</p>
                <p class="mt-1 text-sm text-gray-500 dark:text-gray-400">No problems, approvals or checks waiting.</p>
            </div>
        @else
            <ul class="flex-1 divide-y divide-[var(--esy-line)] border-t border-[var(--esy-line)]">
                @foreach ($items as $item)
                    <li>
                        <a href="{{ $item['url'] }}" wire:navigate class="group flex items-center gap-3 px-5 py-3.5 transition hover:bg-gray-50 dark:hover:bg-white/[0.03]">
                            <span @class([
                                'flex size-9 shrink-0 items-center justify-center rounded-[0.625rem]',
                                'bg-rose-50 text-rose-600 dark:bg-rose-400/10 dark:text-rose-400' => $item['tone'] === 'rose',
                                'bg-amber-50 text-amber-600 dark:bg-amber-400/10 dark:text-amber-400' => $item['tone'] === 'amber',
                                'bg-sky-50 text-sky-600 dark:bg-sky-400/10 dark:text-sky-400' => $item['tone'] === 'sky',
                            ])>
                                <x-filament::icon :icon="$item['icon']" class="size-[1.125rem]" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-sm font-semibold text-gray-950 dark:text-white">{{ $item['title'] }}</p>
                                <p class="truncate text-[0.8125rem] text-gray-500 dark:text-gray-400">{{ $item['hint'] }}</p>
                            </div>
                            <span class="esy-num text-[0.9375rem] font-semibold text-gray-950 dark:text-white">{{ $item['count'] }}</span>
                            <x-filament::icon icon="heroicon-m-chevron-right" class="size-4 text-gray-300 transition group-hover:translate-x-0.5 group-hover:text-gray-500 dark:text-gray-600" />
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
</x-filament-widgets::widget>
