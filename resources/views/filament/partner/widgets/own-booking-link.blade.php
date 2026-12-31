<x-filament-widgets::widget>
    <div class="esy-card h-full overflow-hidden">
        <div class="grid h-full xl:grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)]">
            <div class="p-5">
                <div class="flex items-center gap-2.5">
                    <span class="flex size-8 items-center justify-center rounded-lg bg-primary-50 text-primary-600 dark:bg-primary-400/10 dark:text-primary-400">
                        <x-filament::icon icon="heroicon-m-link" class="size-4" />
                    </span>
                    <h2 class="text-[0.9375rem] font-semibold tracking-[-0.01em] text-gray-950 dark:text-white">Your booking link</h2>
                </div>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">Put it on your van, Instagram bio and WhatsApp. Customers book your real free times and pay online, and you're paid automatically.</p>
                <div x-data="{ copied: false }" class="mt-4 flex flex-col gap-2 sm:flex-row">
                    <x-filament::input.wrapper class="flex-1">
                        <x-filament::input type="text" :value="$url" readonly x-ref="link" x-on:focus="$el.select()" />
                    </x-filament::input.wrapper>
                    <x-filament::button icon="heroicon-o-clipboard" x-on:click="navigator.clipboard.writeText($refs.link.value); copied = true; setTimeout(() => copied = false, 2000)">
                        <span x-show="! copied">Copy link</span>
                        <span x-show="copied" x-cloak>Copied</span>
                    </x-filament::button>
                </div>
                @if ($cheaper)
                    <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">Customers who first find you through this link are your clients: ESIAYI's fee on their bookings is {{ $ownPercent }}% instead of {{ $newPercent }}%, for as long as they keep booking you.</p>
                @else
                    <p class="mt-3 text-xs text-gray-500 dark:text-gray-400">Customers who first find you through this link are recorded as your own clients.</p>
                @endif
            </div>
            <div class="border-t border-[var(--esy-line)] bg-gray-50/70 p-5 xl:border-t-0 xl:border-l dark:bg-white/[0.015]">
                <p class="text-sm font-semibold text-gray-950 dark:text-white">Jobs in your own calendar</p>
                <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">New bookings, changes and cancellations appear in Google, Apple or Outlook. Keep this link private.</p>
                <div class="mt-4 flex flex-wrap gap-2 xl:flex-col">
                    <x-filament::button tag="a" color="gray" size="sm" icon="heroicon-o-calendar" :href="'https://calendar.google.com/calendar/r?cid='.urlencode(str_replace(['https://', 'http://'], 'webcal://', $calendarUrl))" target="_blank">Add to Google Calendar</x-filament::button>
                    <x-filament::button tag="a" color="gray" size="sm" icon="heroicon-o-calendar" :href="str_replace(['https://', 'http://'], 'webcal://', $calendarUrl)">Add to Apple or Outlook</x-filament::button>
                </div>
            </div>
        </div>
    </div>
</x-filament-widgets::widget>
