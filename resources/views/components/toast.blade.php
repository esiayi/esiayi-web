@if ($message = session('status'))
    <div x-data="{ show: true }" x-init="setTimeout(() => show = false, 6000)" x-show="show" x-transition.opacity.duration.300ms
         role="status" class="fixed inset-x-0 bottom-6 z-50 flex justify-center px-4">
        <div class="flex max-w-lg items-start gap-3 rounded-xl bg-ink px-4 py-3 text-sm text-white shadow-lg">
            <x-heroicon-m-check-circle class="mt-0.5 size-5 shrink-0" aria-hidden="true" />
            <p>{{ $message }}</p>
            <button type="button" x-on:click="show = false" class="-mr-1 ml-2 text-zinc-400 hover:text-white" aria-label="Dismiss">
                <x-heroicon-m-x-mark class="size-5" />
            </button>
        </div>
    </div>
@endif
