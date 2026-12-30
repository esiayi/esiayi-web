<div class="container-page max-w-3xl py-10">
    <div class="flex items-center justify-between gap-4">
        <h1 class="text-3xl font-semibold tracking-tight">Your cars</h1>
        @unless ($adding)
            <button wire:click="$set('adding', true)" class="btn btn-secondary btn-sm"><x-heroicon-m-plus class="size-4" aria-hidden="true" /> Add a car</button>
        @endunless
    </div>

    @if ($adding)
        <form wire:submit="save" class="card mt-8 space-y-6 p-6">
            <x-vehicle-fields />
            <div class="flex gap-2">
                <button class="btn btn-primary">Save car</button>
                <button type="button" wire:click="$set('adding', false)" class="btn btn-secondary">Cancel</button>
            </div>
        </form>
    @endif

    <ul class="mt-8 divide-y divide-zinc-200 border-y border-zinc-200">
        @forelse ($this->vehicles as $vehicle)
            <li class="flex items-center gap-4 py-4" wire:key="vehicle-{{ $vehicle->id }}">
                <span class="rounded-md border-2 border-ink bg-amber-300 px-2 py-1 text-sm font-bold tracking-wider">{{ $vehicle->registration }}</span>
                <span class="flex-1 text-[15px] text-zinc-600">{{ collect([$vehicle->description(), $vehicle->size_class->label()])->filter()->join(' · ') }}</span>
                <button wire:click="remove({{ $vehicle->id }})" wire:confirm="Remove {{ $vehicle->registration }}?" class="btn btn-ghost btn-sm text-zinc-500">Remove</button>
            </li>
        @empty
            @unless ($adding)
                <li class="py-10 text-center text-zinc-600">No cars yet. Add one to see exact prices.</li>
            @endunless
        @endforelse
    </ul>

    @if (config('fleet.enabled'))
        <div class="mt-10 flex flex-col gap-4 rounded-2xl bg-zinc-50 p-6 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="font-semibold">Courtesy cars</p>
                <p class="text-[15px] text-zinc-600">Borrow one of ours while your car is at a detailer's unit. We check your licence once first.</p>
            </div>
            <a href="{{ route('driver-check') }}" class="btn btn-secondary shrink-0">{{ auth()->user()->latestDriverCheck()?->status->label() ?? 'Do the driver check' }}</a>
        </div>
    @endif
</div>
