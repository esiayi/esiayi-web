<x-filament-widgets::widget>
    <x-filament::section heading="Still needed from you" description="These don't stop customers booking you today.">
        <ul class="list-disc space-y-1 ps-5 text-sm text-gray-700 dark:text-gray-300">
            @foreach ($items as $item)
                <li>{{ $item }}</li>
            @endforeach
        </ul>
        <x-filament::link :href="$profileUrl" class="mt-3 inline-block">Open your business profile</x-filament::link>
    </x-filament::section>
</x-filament-widgets::widget>
