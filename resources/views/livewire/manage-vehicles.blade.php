<div class="mx-auto max-w-2xl px-4 py-10 sm:px-6">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-semibold tracking-tight">Your cars</h1>
        @unless ($adding)
            <button wire:click="$set('adding', true)" class="btn btn-secondary">Add a car</button>
        @endunless
    </div>

    @if ($adding)
        <form wire:submit="save" class="card mt-6 space-y-5 p-5">
            <x-vehicle-fields />
            <div class="flex gap-2">
                <button class="btn btn-primary">Save car</button>
                <button type="button" wire:click="$set('adding', false)" class="btn btn-secondary">Cancel</button>
            </div>
        </form>
    @endif

    <ul class="mt-6 space-y-3">
        @forelse ($this->vehicles as $vehicle)
            <li class="card flex items-center justify-between gap-4 p-4" wire:key="vehicle-{{ $vehicle->id }}">
                <div>
                    <p class="font-medium">{{ $vehicle->registration }}</p>
                    <p class="text-sm text-zinc-600">{{ collect([$vehicle->description(), $vehicle->size_class->label()])->filter()->join(' · ') }}</p>
                </div>
                <button wire:click="remove({{ $vehicle->id }})" wire:confirm="Remove {{ $vehicle->registration }}?" class="text-sm text-zinc-500 hover:text-red-600">Remove</button>
            </li>
        @empty
            @unless ($adding)
                <li class="text-zinc-600">No cars yet.</li>
            @endunless
        @endforelse
    </ul>

    @if (config('fleet.enabled'))
        <div class="card mt-10 p-5">
            <h2 class="font-semibold">Courtesy cars</h2>
            <p class="mt-1 text-sm text-zinc-600">Borrow one of our cars while yours is at a detailer's unit. We check your licence once first.</p>
            <a href="{{ route('driver-check') }}" class="btn btn-secondary mt-4">{{ auth()->user()->latestDriverCheck()?->status->label() ?? 'Do the driver check' }}</a>
        </div>
    @endif
</div>
