{{-- The source of the images in public/images/paint: render this, capture it at 1600x1200, save as JPEG. Pages use <x-paint>. --}}
@props(['state' => 'after', 'id' => 'p', 'beads' => 90, 'seed' => 7, 'tint' => 'blue'])
@php
    // A small repeatable generator, so the beads sit in the same place on every render.
    $s = $seed;
    $rand = function () use (&$s) { $s = ($s * 1103515245 + 12345) % 2147483648; return $s / 2147483648; };
    $drops = [];
    for ($i = 0; $i < $beads; $i++) {
        $r = 3 + pow($rand(), 1.9) * 34;
        $drops[] = [round($rand() * 820 - 10, 1), round($rand() * 620 - 10, 1), round($r, 1)];
    }
    $spots = [];
    for ($i = 0; $i < 26; $i++) {
        $spots[] = [round($rand() * 800, 1), round($rand() * 600, 1), round(4 + $rand() * 18, 1)];
    }
@endphp
<svg viewBox="0 0 800 600" preserveAspectRatio="xMidYMid slice" {{ $attributes->merge(['class' => 'block size-full']) }} aria-hidden="true">
    <defs>
        <linearGradient id="{{ $id }}-paint" x1="0" y1="0" x2="1" y2="1">
            @if ($state === 'after' && $tint === 'graphite')
                <stop offset="0" stop-color="#4a5361" /><stop offset="0.45" stop-color="#1f242c" /><stop offset="1" stop-color="#090b0e" />
            @elseif ($state === 'after' && $tint === 'pearl')
                <stop offset="0" stop-color="#2a2340" /><stop offset="0.45" stop-color="#110e1c" /><stop offset="1" stop-color="#040308" />
            @elseif ($state === 'after')
                <stop offset="0" stop-color="#123a63" /><stop offset="0.45" stop-color="#071a2e" /><stop offset="1" stop-color="#02060c" />
            @else
                <stop offset="0" stop-color="#3b4048" /><stop offset="0.5" stop-color="#2a2e34" /><stop offset="1" stop-color="#1b1e22" />
            @endif
        </linearGradient>
        <filter id="{{ $id }}-flake" x="0" y="0" width="100%" height="100%">
            <feTurbulence type="fractalNoise" baseFrequency="{{ $state === 'after' ? '1.6' : '0.9' }}" numOctaves="2" seed="{{ $seed }}" result="n" />
            <feColorMatrix in="n" type="matrix" values="{{ $state === 'after' ? '0 0 0 0 0.75  0 0 0 0 0.88  0 0 0 0 1  0 0 0 1.4 -0.95' : '0 0 0 0 0.55  0 0 0 0 0.5  0 0 0 0 0.42  0 0 0 2.2 -1.25' }}" />
        </filter>
        <filter id="{{ $id }}-blur-l"><feGaussianBlur stdDeviation="46" /></filter>
        <filter id="{{ $id }}-blur-s"><feGaussianBlur stdDeviation="2.2" /></filter>
        <radialGradient id="{{ $id }}-drop" cx="50%" cy="50%" r="50%" fx="38%" fy="32%">
            <stop offset="0" stop-color="#ffffff" stop-opacity="0.5" />
            <stop offset="0.22" stop-color="#cfe8ff" stop-opacity="0.12" />
            <stop offset="0.7" stop-color="#0b2742" stop-opacity="0.05" />
            <stop offset="1" stop-color="#000000" stop-opacity="0.55" />
        </radialGradient>
        <linearGradient id="{{ $id }}-sheen" x1="0" y1="0" x2="1" y2="0">
            <stop offset="0" stop-color="#fff" stop-opacity="0" /><stop offset="0.5" stop-color="#fff" stop-opacity="0.22" /><stop offset="1" stop-color="#fff" stop-opacity="0" />
        </linearGradient>
    </defs>

    <rect width="800" height="600" fill="url(#{{ $id }}-paint)" />
    <rect width="800" height="600" filter="url(#{{ $id }}-flake)" opacity="{{ $state === 'after' ? '0.35' : '0.4' }}" />

    @if ($state === 'after')
        {{-- The reflection a polished panel throws back. --}}
        <ellipse cx="250" cy="120" rx="420" ry="90" fill="#bfe3ff" opacity="0.16" filter="url(#{{ $id }}-blur-l)" transform="rotate(-14 250 120)" />
        <path d="M-20 360 C 200 300, 520 300, 840 250" stroke="#ffffff" stroke-width="3" opacity="0.28" fill="none" filter="url(#{{ $id }}-blur-s)" />
        <path d="M-20 372 C 200 314, 520 314, 840 264" stroke="#7cc8ff" stroke-width="1.2" opacity="0.35" fill="none" />
        @foreach ($drops as [$x, $y, $r])
            <g>
                <ellipse cx="{{ $x + $r * 0.18 }}" cy="{{ $y + $r * 0.28 }}" rx="{{ $r }}" ry="{{ $r * 0.92 }}" fill="#000" opacity="0.28" />
                <circle cx="{{ $x }}" cy="{{ $y }}" r="{{ $r }}" fill="url(#{{ $id }}-drop)" />
                <ellipse cx="{{ $x - $r * 0.34 }}" cy="{{ $y - $r * 0.38 }}" rx="{{ max(0.8, $r * 0.26) }}" ry="{{ max(0.6, $r * 0.17) }}" fill="#fff" opacity="0.9" transform="rotate(-30 {{ $x - $r * 0.34 }} {{ $y - $r * 0.38 }})" />
                <path d="M {{ $x - $r * 0.5 }} {{ $y + $r * 0.55 }} Q {{ $x }} {{ $y + $r * 0.95 }} {{ $x + $r * 0.55 }} {{ $y + $r * 0.45 }}" stroke="#9fd6ff" stroke-width="{{ max(0.6, $r * 0.08) }}" opacity="0.45" fill="none" stroke-linecap="round" />
            </g>
        @endforeach
    @else
        {{-- Unprotected paint: dull, dusty, with dried water spots. --}}
        @foreach ($spots as [$x, $y, $r])
            <circle cx="{{ $x }}" cy="{{ $y }}" r="{{ $r }}" fill="none" stroke="#c9c2b4" stroke-width="{{ 0.6 + $r / 14 }}" opacity="0.28" />
        @endforeach
        <rect width="800" height="600" fill="#d6cbb8" opacity="0.1" />
        <ellipse cx="560" cy="470" rx="260" ry="120" fill="#8a7a62" opacity="0.18" filter="url(#{{ $id }}-blur-l)" />
    @endif
</svg>
