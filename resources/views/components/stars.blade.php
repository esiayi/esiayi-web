@props(['rating' => null, 'count' => 0, 'size' => 'sm'])
@php $px = $size === 'lg' ? 'size-5' : 'size-4'; @endphp
@if ($count > 0)
    <span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1 text-sm']) }} aria-label="Rated {{ number_format($rating, 1) }} out of 5 from {{ $count }} {{ Str::plural('review', $count) }}">
        <x-heroicon-s-star class="{{ $px }} text-ink" aria-hidden="true" />
        <span class="font-semibold">{{ number_format($rating, 1) }}</span>
        <span class="text-zinc-500">({{ $count }})</span>
    </span>
@else
    <span {{ $attributes->merge(['class' => 'badge']) }}>New</span>
@endif
