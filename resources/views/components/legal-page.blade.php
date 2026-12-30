@props(['title', 'summary', 'sections' => []])
<x-layouts::app :title="$title" :header-search="false">
    <x-hero-band :seed="11">
        <div class="container-page py-10 sm:py-14">
            <p class="eyebrow">Legal</p>
            <h1 class="display mt-2 text-4xl sm:text-6xl">{{ $title }}</h1>
            <p class="mt-3 max-w-2xl text-zinc-300">{{ $summary }}</p>
            <p class="mt-4 text-sm text-zinc-400">In force from <x-legal-fill key="effective_date" /></p>
        </div>
    </x-hero-band>

    <div class="container-page grid gap-12 py-12 lg:grid-cols-[220px_1fr]">
        <nav class="hidden lg:block" aria-label="On this page">
            <div class="sticky top-24 space-y-1 text-sm">
                <p class="mb-3 font-semibold">On this page</p>
                @foreach ($sections as $id => $label)
                    <a href="#{{ $id }}" class="block rounded-md px-2 py-1.5 text-zinc-600 hover:bg-zinc-100 hover:text-ink">{{ $label }}</a>
                @endforeach
                <div class="mt-6 border-t border-zinc-200 pt-4">
                    <p class="mb-2 font-semibold">Other documents</p>
                    @foreach (['legal.terms' => 'Customer terms', 'legal.detailers' => 'Detailer terms', 'legal.privacy' => 'Privacy policy', 'legal.cookies' => 'Cookie policy', 'legal.hire' => 'Courtesy car hire terms'] as $route => $label)
                        <a href="{{ route($route) }}" class="block rounded-md px-2 py-1.5 {{ request()->routeIs($route) ? 'font-semibold text-ink' : 'text-zinc-600 hover:bg-zinc-100 hover:text-ink' }}">{{ $label }}</a>
                    @endforeach
                </div>
            </div>
        </nav>

        <article class="legal max-w-3xl">
            @if (config('legal.draft'))
                <div class="mb-10 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900" role="note">
                    <p class="font-semibold">Draft for legal review. Not yet in force.</p>
                    <p class="mt-1">These pages describe how ESIAYI works today, in plain English. A solicitor should review them before launch. Highlighted text still has to be confirmed.</p>
                </div>
            @endif
            {{ $slot }}
        </article>
    </div>
</x-layouts::app>
