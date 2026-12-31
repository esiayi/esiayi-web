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
        <div class="mt-6 border-t border-gray-100 pt-5 dark:border-white/10">
            <p class="text-sm font-semibold text-gray-950 dark:text-white">Your ESIAYI jobs in your own calendar</p>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">Subscribe once and new bookings, changes and cancellations appear in Google, Apple or Outlook Calendar. Keep this link private.</p>
            <div class="mt-3 flex flex-wrap gap-2">
                <x-filament::button tag="a" color="gray" size="sm" icon="heroicon-o-calendar" :href="'https://calendar.google.com/calendar/r?cid='.urlencode(str_replace(['https://', 'http://'], 'webcal://', $calendarUrl))" target="_blank">Add to Google Calendar</x-filament::button>
                <x-filament::button tag="a" color="gray" size="sm" icon="heroicon-o-calendar" :href="str_replace(['https://', 'http://'], 'webcal://', $calendarUrl)">Add to Apple or Outlook</x-filament::button>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
