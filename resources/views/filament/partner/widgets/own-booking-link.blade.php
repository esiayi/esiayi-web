<x-filament-widgets::widget>
    <x-filament::section heading="Your booking link" description="Put it on your van, Instagram bio and WhatsApp. Customers book your real free times and pay online, and you're paid automatically.">
        <div x-data="{ copied: false }" class="flex flex-col gap-2 sm:flex-row">
            <x-filament::input.wrapper class="flex-1">
                <x-filament::input type="text" :value="$url" readonly x-ref="link" x-on:focus="$el.select()" />
            </x-filament::input.wrapper>
            <x-filament::button color="gray" icon="heroicon-o-clipboard" x-on:click="navigator.clipboard.writeText($refs.link.value); copied = true; setTimeout(() => copied = false, 2000)">
                <span x-show="! copied">Copy link</span>
                <span x-show="copied" x-cloak>Copied</span>
            </x-filament::button>
        </div>
        @if ($cheaper)
            <p class="mt-3 text-sm text-gray-600 dark:text-gray-300">Customers who first find you through this link are your clients: ESIAYI's fee on their bookings is {{ $ownPercent }}% instead of {{ $newPercent }}%, for as long as they keep booking you.</p>
        @else
            <p class="mt-3 text-sm text-gray-600 dark:text-gray-300">Customers who first find you through this link are recorded as your own clients.</p>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
