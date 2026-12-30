@props(['n', 'title', 'done' => false, 'optional' => false])
<section {{ $attributes->merge(['class' => 'border-b border-zinc-200 py-8 first:pt-0 last:border-0']) }}>
    <h2 class="flex items-center gap-3 text-xl font-semibold tracking-tight">
        @if ($done)
            <span class="flex size-7 items-center justify-center rounded-full bg-ink text-white"><x-heroicon-m-check class="size-4" aria-hidden="true" /></span>
        @else
            <span class="flex size-7 items-center justify-center rounded-full border border-zinc-300 text-sm font-semibold">{{ $n }}</span>
        @endif
        {{ $title }}
        @if ($optional)<span class="text-sm font-normal text-zinc-500">Optional</span>@endif
    </h2>
    <div class="mt-5 sm:pl-10">{{ $slot }}</div>
</section>
