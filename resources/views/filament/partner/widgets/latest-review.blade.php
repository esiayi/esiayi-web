@php use App\Support\Format; @endphp
<x-filament-widgets::widget>
    <div class="esy-card flex h-full flex-col p-5">
        <p class="text-[0.8125rem] font-medium text-gray-500 dark:text-gray-400">Reviews</p>
        @if ($count === 0)
            <div class="flex flex-1 flex-col items-center justify-center py-6 text-center">
                <x-filament::icon icon="heroicon-o-star" class="size-7 text-gray-300 dark:text-gray-600" />
                <p class="mt-3 text-sm text-gray-500 dark:text-gray-400">Reviews show here after your first finished job.</p>
            </div>
        @else
            <div class="mt-1.5 flex items-baseline gap-2">
                <p class="esy-num text-[1.875rem] font-semibold leading-none text-gray-950 dark:text-white">{{ number_format($average, 1) }}</p>
                <p class="text-lg tracking-wider text-amber-400" aria-label="{{ number_format($average, 1) }} out of 5">{{ str_repeat('★', (int) round($average)) }}<span class="text-gray-200 dark:text-gray-700">{{ str_repeat('★', 5 - (int) round($average)) }}</span></p>
            </div>
            <p class="text-xs text-gray-500 dark:text-gray-400">From {{ $count }} {{ str('review')->plural($count) }}</p>
            @if ($latest)
                <figure class="mt-5 flex-1 border-t border-[var(--esy-line)] pt-4">
                    <blockquote class="text-sm leading-relaxed text-gray-700 dark:text-gray-300">“{{ \Illuminate\Support\Str::limit($latest->comment ?: 'No comment, just stars.', 180) }}”</blockquote>
                    <figcaption class="mt-2 text-xs text-gray-500 dark:text-gray-400">
                        {{ str($latest->customer?->name)->before(' ')->toString() ?: 'A customer' }} · {{ str_repeat('★', $latest->rating) }} · {{ Format::local($latest->created_at)->format('j M') }}
                    </figcaption>
                </figure>
            @endif
        @endif
    </div>
</x-filament-widgets::widget>
