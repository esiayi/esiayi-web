@props(['title', 'subtitle' => null])
<x-layouts::app :title="$title" :header-search="false">
    <div class="mx-auto max-w-md px-5 py-12 sm:py-20">
        <div class="card p-8 shadow-[0_6px_24px_rgba(0,0,0,0.06)]">
            <h1 class="text-2xl font-semibold tracking-tight">{{ $title }}</h1>
            @if ($subtitle)
                <p class="mt-1.5 text-[15px] text-zinc-600">{{ $subtitle }}</p>
            @endif
            <div class="mt-8">{{ $slot }}</div>
        </div>
    </div>
</x-layouts::app>
