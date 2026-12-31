<x-filament-widgets::widget>
    <div class="esy-card flex h-full flex-col p-5">
        <div class="flex items-start justify-between gap-3">
            <div>
                <p class="text-[0.8125rem] font-medium text-gray-500 dark:text-gray-400">Earnings this week</p>
                <p class="esy-num mt-1.5 text-[1.875rem] font-semibold leading-none text-gray-950 dark:text-white">{{ $week }}</p>
            </div>
            <a href="{{ $payoutsUrl }}" wire:navigate class="text-[0.8125rem] font-semibold text-primary-600 hover:text-primary-500 dark:text-primary-400">Payouts</a>
        </div>

        <div class="mt-5 flex h-24 items-end gap-2" aria-hidden="true">
            @foreach ($days as $day)
                <div class="flex flex-1 flex-col items-center gap-1.5">
                    <div class="flex h-20 w-full items-end">
                        <div @class([
                            'w-full rounded-md transition-all',
                            'bg-[var(--color-brand)]' => $day['today'],
                            'bg-primary-500/25 dark:bg-primary-400/25' => ! $day['today'] && $day['pence'] > 0,
                            'bg-gray-100 dark:bg-white/5' => $day['pence'] === 0,
                        ]) style="height: {{ $day['pence'] ? max(8, round($day['pence'] / $max * 100)) : 6 }}%"></div>
                    </div>
                    <span @class(['text-[0.6875rem] font-medium', 'text-gray-950 dark:text-white' => $day['today'], 'text-gray-400' => ! $day['today']])>{{ mb_substr($day['label'], 0, 1) }}</span>
                </div>
            @endforeach
        </div>

        <dl class="mt-5 grid grid-cols-3 gap-2 border-t border-[var(--esy-line)] pt-4">
            <div>
                <dt class="text-xs text-gray-500 dark:text-gray-400">On hold</dt>
                <dd class="esy-num mt-0.5 text-sm font-semibold text-gray-950 dark:text-white">{{ $held }}</dd>
                <dd class="text-[0.6875rem] text-gray-500">{{ $releases ? 'from '.$releases : '48 h after a job' }}</dd>
            </div>
            <div>
                <dt class="text-xs text-gray-500 dark:text-gray-400">Paid this month</dt>
                <dd class="esy-num mt-0.5 text-sm font-semibold text-gray-950 dark:text-white">{{ $paidMonth }}</dd>
            </div>
            <div>
                <dt class="text-xs text-gray-500 dark:text-gray-400">Rating</dt>
                <dd class="esy-num mt-0.5 text-sm font-semibold text-gray-950 dark:text-white">{{ $rating ? '★ '.$rating : 'None yet' }}</dd>
                @if ($reviews)<dd class="text-[0.6875rem] text-gray-500">{{ $reviews }} {{ str('review')->plural($reviews) }}</dd>@endif
            </div>
        </dl>
    </div>
</x-filament-widgets::widget>
