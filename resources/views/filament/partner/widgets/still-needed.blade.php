<x-filament-widgets::widget>
    <div class="flex flex-col gap-3 rounded-xl bg-amber-50 px-4 py-3.5 ring-1 ring-amber-200 sm:flex-row sm:items-start sm:justify-between dark:bg-amber-400/10 dark:ring-amber-400/20">
        <div class="flex gap-2.5">
            <x-filament::icon icon="heroicon-m-clipboard-document-check" class="mt-0.5 size-4 shrink-0 text-amber-600 dark:text-amber-300" />
            <div>
                <p class="text-sm font-semibold text-amber-950 dark:text-amber-100">Still needed from you</p>
                <p class="text-[0.8125rem] text-amber-800 dark:text-amber-200/80">These don't stop customers booking you today.</p>
                <ul class="mt-2 space-y-1 text-sm text-amber-900 dark:text-amber-100">
                    @foreach ($items as $item)
                        <li>{{ $item }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
        <a href="{{ $profileUrl }}" wire:navigate class="shrink-0 rounded-lg bg-white px-3 py-1.5 text-center text-sm font-semibold text-gray-950 shadow-sm ring-1 ring-black/5 hover:bg-gray-50">Open your business profile</a>
    </div>
</x-filament-widgets::widget>
