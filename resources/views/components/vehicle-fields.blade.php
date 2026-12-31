@php use App\Domain\Catalogue\Enums\SizeClass; use App\Domain\Vehicles\Support\Dvla; @endphp
<div class="space-y-5">
    <div>
        <label for="vf-reg" class="label">Registration</label>
        <div class="flex gap-2">
            <input id="vf-reg" wire:model="vehicleForm.registration" class="input max-w-48 font-semibold tracking-wider uppercase" placeholder="AB12 CDE" autocomplete="off">
            @if (Dvla::isConfigured())
                <button type="button" wire:click="lookUpRegistration" class="btn btn-secondary">Find my car</button>
            @endif
        </div>
        @error('vehicleForm.registration') <p class="error">{{ $message }}</p> @enderror
        @if ($this->vehicleForm->lookupMessage) <p class="hint">{{ $this->vehicleForm->lookupMessage }}</p> @endif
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
    @error('vehicleForm.year') <p class="error">{{ $message }}</p> @enderror
    <fieldset>
        <legend class="label">Size</legend>
        <div class="grid gap-2 sm:grid-cols-2">
            @foreach (SizeClass::cases() as $size)
                <label class="option">
                    <input type="radio" wire:model="vehicleForm.sizeClass" value="{{ $size->value }}" class="mt-1 accent-ink">
                    <span class="text-[15px]"><span class="font-semibold">{{ $size->label() }}</span><span class="block text-sm text-zinc-500">{{ $size->examples() }}</span></span>
                </label>
            @endforeach
            <label class="option">
                <input type="radio" wire:model="vehicleForm.sizeClass" value="{{ App\Livewire\Forms\VehicleForm::UNSURE }}" class="mt-1 accent-ink">
                <span class="text-[15px]"><span class="font-semibold">Not sure</span><span class="block text-sm text-zinc-500">We'll price it as medium. The detailer checks the size when they see the car, and if it's bigger you pay the difference before they start.</span></span>
            </label>
        </div>
        @error('vehicleForm.sizeClass') <p class="error">{{ $message }}</p> @enderror
    </fieldset>
</div>
