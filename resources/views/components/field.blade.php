@props(['name', 'label', 'type' => 'text', 'hint' => null])
<div>
    <label for="{{ $name }}" class="label">{{ $label }}</label>
    @if ($type === 'password')
        <div class="relative" x-data="{ show: false }">
            <input id="{{ $name }}" name="{{ $name }}" type="password" x-bind:type="show ? 'text' : 'password'" {{ $attributes->merge(['class' => 'input pr-12']) }}>
            <button type="button" x-on:click="show = ! show" x-bind:aria-pressed="show" x-bind:aria-label="show ? 'Hide password' : 'Show password'" aria-label="Show password"
                    class="absolute inset-y-0 right-0 flex w-12 items-center justify-center rounded-r-lg text-zinc-500 hover:text-ink">
                <x-heroicon-o-eye class="size-5" x-show="! show" aria-hidden="true" />
                <x-heroicon-o-eye-slash class="size-5" x-show="show" x-cloak aria-hidden="true" />
            </button>
        </div>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" {{ $attributes->merge(['class' => 'input']) }}>
    @endif
    @if ($hint)<p class="hint">{{ $hint }}</p>@endif
    @error($name)<p class="error">{{ $message }}</p>@enderror
</div>
