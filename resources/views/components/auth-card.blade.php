@props(['title', 'subtitle' => null])
<x-layouts::app :title="$title" :header-search="false">
    <div class="container-page py-10 sm:py-16">
        <div class="grid overflow-hidden rounded-[28px] border border-zinc-200 shadow-[0_24px_60px_rgba(10,12,16,0.10)] lg:grid-cols-2">
            <div class="p-8 sm:p-12">
                <h1 class="display text-4xl sm:text-5xl">{{ $title }}</h1>
                @if ($subtitle)
                    <p class="mt-2 text-[15px] text-zinc-600">{{ $subtitle }}</p>
                @endif
                <div class="mt-8 max-w-md">{{ $slot }}</div>
            </div>
            <div class="on-dark relative hidden min-h-[520px] lg:block">
                <x-paint state="after" id="auth-paint" :seed="23" :beads="120" class="absolute inset-0" />
                <div class="absolute inset-x-0 bottom-0 bg-gradient-to-t from-black/80 to-transparent p-10 text-white">
                    <p class="eyebrow">ESIAYI</p>
                    <p class="display mt-2 text-4xl">Showroom shine, booked in minutes.</p>
                </div>
            </div>
        </div>
    </div>
</x-layouts::app>
