@php use App\Domain\Catalogue\Enums\SizeClass; use App\Domain\Vehicles\Support\Dvla; @endphp
<div class="space-y-4">
    <div>
        <label for="vf-reg" class="label">Registration</label>
        <div class="flex gap-2">
            <input id="vf-reg" wire:model="vehicleForm.registration" class="input uppercase" placeholder="AB12 CDE" autocomplete="off">
            @if (Dvla::isConfigured())
                <button type="button" wire:click="lookUpRegistration" class="btn btn-secondary shrink-0">Find car</button>
            @endif
        </div>
        @error('vehicleForm.registration') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
        @if ($this->vehicleForm->lookupMessage) <p class="mt-1.5 text-sm text-zinc-600">{{ $this->vehicleForm->lookupMessage }}</p> @endif
    </div>
    <div class="grid grid-cols-3 gap-3">
        <div class="col-span-3 sm:col-span-1">
            <label for="vf-make" class="label">Make</label>
            <input id="vf-make" wire:model="vehicleForm.make" class="input" placeholder="Ford">
        </div>
        <div class="col-span-2 sm:col-span-1">
            <label for="vf-colour" class="label">Colour</label>
            <input id="vf-colour" wire:model="vehicleForm.colour" class="input" placeholder="Silver">
        </div>
        <div>
            <label for="vf-year" class="label">Year</label>
            <input id="vf-year" wire:model="vehicleForm.year" class="input" inputmode="numeric" placeholder="2019">
        </div>
    </div>
    @error('vehicleForm.year') <p class="text-sm text-red-600">{{ $message }}</p> @enderror
    <fieldset>
        <legend class="label">Size</legend>
        <div class="grid gap-2 sm:grid-cols-2">
            @foreach (SizeClass::cases() as $size)
                <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-zinc-300 p-3 has-checked:border-zinc-900 has-checked:ring-1 has-checked:ring-zinc-900">
                    <input type="radio" wire:model="vehicleForm.sizeClass" value="{{ $size->value }}" class="mt-0.5">
                    <span class="text-sm"><span class="font-medium">{{ $size->label() }}</span><br><span class="text-zinc-500">{{ $size->examples() }}</span></span>
                </label>
            @endforeach
        </div>
        @error('vehicleForm.sizeClass') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
    </fieldset>
</div>
