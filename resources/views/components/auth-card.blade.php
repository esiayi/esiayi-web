@props(['title', 'subtitle' => null])

<x-layouts::app :title="$title">
    <div class="mx-auto max-w-md px-4 py-12 sm:py-16">
        <h1 class="text-2xl font-semibold tracking-tight">{{ $title }}</h1>
        @if ($subtitle)
            <p class="mt-2 text-sm text-zinc-600">{{ $subtitle }}</p>
        @endif
        <div class="card mt-8 p-6">
            {{ $slot }}
        </div>
    </div>
</x-layouts::app>
