@props(['action', 'title', 'confirm' => 'Yes, continue', 'cancel' => 'Go back', 'danger' => false])
{{-- A form that asks "are you sure?" in a dialog before it submits. The trigger slot opens it with open = true. --}}
@php $formId = 'confirm-'.Str::random(8); @endphp
<form id="{{ $formId }}" method="POST" action="{{ $action }}" x-data="{ open: false }" {{ $attributes }}>
    @csrf
    {{ $trigger }}
    <template x-teleport="body">
        <div x-cloak x-show="open" x-transition.opacity.duration.150ms x-on:keydown.escape.window="open = false"
             class="fixed inset-0 z-50 flex items-end justify-center bg-black/50 p-4 sm:items-center" role="dialog" aria-modal="true">
            <div x-show="open" x-transition.scale.95.origin.bottom x-on:click.outside="open = false" x-trap.noscroll="open"
                 class="w-full max-w-md rounded-2xl bg-white p-6 shadow-2xl">
                <h2 class="text-lg font-semibold tracking-tight">{{ $title }}</h2>
                <div class="mt-2 text-[15px] text-zinc-600">{{ $slot }}</div>
                <div class="mt-6 flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                    <button type="button" class="btn btn-secondary" x-on:click="open = false">{{ $cancel }}</button>
                    <button type="submit" form="{{ $formId }}" class="btn {{ $danger ? 'btn-danger' : 'btn-dark' }}">{{ $confirm }}</button>
                </div>
            </div>
        </div>
    </template>
</form>
