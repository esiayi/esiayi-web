@props(['tint' => 'blue', 'seed' => 5])
{{-- The dark, glossy band at the top of inner pages. --}}
<section {{ $attributes->merge(['class' => 'on-dark relative overflow-hidden bg-night text-white']) }}>
    <div class="pointer-events-none absolute inset-y-0 right-0 w-full opacity-60 [mask-image:linear-gradient(to_right,transparent,black_55%)] sm:w-2/3">
        <x-paint state="after" :id="'band-'.$seed" :seed="$seed" :beads="60" :tint="$tint" />
    </div>
    <div class="relative">{{ $slot }}</div>
</section>
