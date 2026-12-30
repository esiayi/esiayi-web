@props(['business', 'class' => 'size-14 text-lg'])
@if ($business->cover_photo_path)
    <img src="{{ Storage::disk(config('filesystems.media_disk'))->url($business->cover_photo_path) }}" alt="" {{ $attributes->merge(['class' => "{$class} shrink-0 rounded-xl object-cover"]) }}>
@else
    <span {{ $attributes->merge(['class' => "{$class} flex shrink-0 items-center justify-center rounded-xl bg-zinc-100 font-semibold text-zinc-700"]) }} aria-hidden="true">
        {{ collect(explode(' ', $business->name))->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->join('') }}
    </span>
@endif
