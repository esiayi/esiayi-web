@php
    $done = collect($checks)->where('done', true)->count();
    $total = count($checks);
    $circumference = 2 * M_PI * 22;
    $nextKey = collect($checks)->firstWhere('done', false)['key'] ?? null;
@endphp
<x-filament-widgets::widget>
    <div class="esy-card overflow-hidden">
        <div class="flex items-center gap-5 border-b border-[var(--esy-line)] p-5 sm:p-6">
            <div class="relative size-16 shrink-0">
                <svg viewBox="0 0 52 52" class="size-16 -rotate-90" aria-hidden="true">
                    <circle cx="26" cy="26" r="22" fill="none" stroke="currentColor" stroke-width="5" class="text-gray-100 dark:text-white/10" />
                    <circle cx="26" cy="26" r="22" fill="none" stroke="var(--color-brand)" stroke-width="5" stroke-linecap="round"
                        stroke-dasharray="{{ $circumference }}" stroke-dashoffset="{{ $circumference * (1 - $done / max(1, $total)) }}" />
                </svg>
                <span class="esy-num absolute inset-0 flex items-center justify-center text-sm font-semibold text-gray-950 dark:text-white">{{ $done }}/{{ $total }}</span>
            </div>
            <div class="min-w-0">
                <h2 class="text-base font-semibold tracking-[-0.01em] text-gray-950 dark:text-white">{{ $complete ? 'Customers can book you' : 'Before customers can book you' }}</h2>
                <p class="mt-0.5 text-sm text-gray-500 dark:text-gray-400">Status: {{ $business->status->label() }}{{ $business->status_reason ? ': '.$business->status_reason : '' }}</p>
            </div>
        </div>
        <ul class="divide-y divide-[var(--esy-line)]">
            @foreach ($checks as $check)
                <li class="flex items-center gap-4 px-5 py-4 sm:px-6">
                    @if ($check['done'])
                        <span class="flex size-7 shrink-0 items-center justify-center rounded-full bg-emerald-500 text-white">
                            <x-filament::icon icon="heroicon-m-check" class="size-4" />
                        </span>
                    @else
                        <span @class(['flex size-7 shrink-0 items-center justify-center rounded-full ring-2', 'ring-primary-500' => $check['key'] === $nextKey, 'ring-gray-200 dark:ring-white/10' => $check['key'] !== $nextKey])></span>
                    @endif
                    <div class="min-w-0 flex-1">
                        <p @class(['text-sm font-semibold', 'text-gray-400 dark:text-gray-500' => $check['done'], 'text-gray-950 dark:text-white' => ! $check['done']])>{{ $check['label'] }}</p>
                        @unless ($check['done'])
                            <p class="mt-0.5 text-[0.8125rem] text-gray-500 dark:text-gray-400">{{ $check['hint'] }}</p>
                        @endunless
                    </div>
                    @if (! $check['done'] && isset($links[$check['key']]))
                        <x-filament::button tag="a" :href="$links[$check['key']]" size="sm" :color="$check['key'] === $nextKey ? 'primary' : 'gray'">
                            {{ $check['key'] === $nextKey ? 'Do this next' : 'Open' }}
                        </x-filament::button>
                    @elseif (! $check['done'])
                        <span class="text-xs font-medium text-gray-400">Waiting on ESIAYI</span>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
</x-filament-widgets::widget>
