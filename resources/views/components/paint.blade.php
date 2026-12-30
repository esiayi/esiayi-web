@props(['state' => 'after', 'tint' => 'blue', 'beads' => 60, 'id' => null, 'seed' => null, 'eager' => false])
@php
    // Pre-rendered from paint-source.blade.php: live SVG filters made scrolling choppy.
    $file = $state === 'before' ? 'before' : ($beads >= 100 ? 'after-blue' : $tint);
@endphp
<img src="{{ asset("images/paint/{$file}.jpg") }}" alt="" width="1400" height="1050" @unless ($eager) loading="lazy" @endunless decoding="async" {{ $attributes->merge(['class' => 'block size-full object-cover']) }}>
