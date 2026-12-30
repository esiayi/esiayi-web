{{-- Drag between dull, dusty paint and a detailed, beaded finish: what customers are paying for. --}}
<div {{ $attributes->merge(['class' => 'relative overflow-hidden select-none']) }}
     x-data="{
        pos: 62, dragging: false,
        set(e) { const r = this.$el.getBoundingClientRect(); this.pos = Math.min(96, Math.max(4, ((e.clientX - r.left) / r.width) * 100)); },
        init() {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
            const frames = [[62, 0], [30, 900], [58, 1800]];
            frames.forEach(([p, t]) => setTimeout(() => { if (! this.dragging) this.pos = p; }, 700 + t));
        },
     }"
     x-on:pointerdown="dragging = true; set($event); $el.setPointerCapture($event.pointerId)"
     x-on:pointermove="dragging && set($event)"
     x-on:pointerup="dragging = false"
     style="touch-action: pan-y">
    <div class="absolute inset-0">
        <x-paint state="after" id="ba-after" :beads="150" />
        <div class="pointer-events-none absolute inset-y-0 -left-1/3 w-1/3 bg-gradient-to-r from-transparent via-white/15 to-transparent" style="animation: sweep 7s ease-in-out infinite"></div>
    </div>
    <div class="absolute inset-0 transition-[clip-path] duration-700 ease-out" :class="dragging && 'duration-0'" :style="`clip-path: inset(0 ${100 - pos}% 0 0)`">
        <x-paint state="before" id="ba-before" />
    </div>

    <span class="absolute top-4 left-4 rounded-full bg-black/55 px-3 py-1 text-xs font-semibold tracking-wide text-white uppercase backdrop-blur">Before</span>
    <span class="absolute top-4 right-4 rounded-full bg-brand px-3 py-1 text-xs font-semibold tracking-wide text-night uppercase">After</span>

    <div class="absolute inset-y-0 transition-[left] duration-700 ease-out" :class="dragging && 'duration-0'" :style="`left: ${pos}%`">
        <div class="absolute inset-y-0 -left-px w-0.5 bg-white/90 shadow-[0_0_0_1px_rgba(0,0,0,0.1)]"></div>
        <button type="button" role="slider" aria-label="Compare before and after" aria-valuemin="0" aria-valuemax="100" :aria-valuenow="Math.round(pos)"
                x-on:keydown.left.prevent="pos = Math.max(4, pos - 5)" x-on:keydown.right.prevent="pos = Math.min(96, pos + 5)"
                class="absolute top-1/2 -left-5 flex size-10 -translate-y-1/2 items-center justify-center rounded-full bg-white text-ink shadow-lg">
            <x-heroicon-m-chevron-up-down class="size-5 rotate-90" aria-hidden="true" />
        </button>
    </div>
</div>
