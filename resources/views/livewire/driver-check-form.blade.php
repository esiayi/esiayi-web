@php use App\Domain\Fleet\Enums\DriverCheckStatus; @endphp
<div class="mx-auto max-w-2xl px-4 py-10 sm:px-6">
    <h1 class="text-2xl font-semibold tracking-tight">Driver check</h1>
    <p class="mt-2 text-zinc-600">You can borrow an ESIAYI courtesy car while your car is at a detailer's unit. We check your licence once, for our insurance: you need to be at least {{ $rules['min_age'] }} with no more than {{ $rules['max_points'] }} points.</p>

    @if ($this->check && ! $editing)
        <div class="card mt-6 p-5">
            <p class="font-semibold">{{ $this->check->status->label() }}</p>
            @if ($this->check->status === DriverCheckStatus::Approved)
                <p class="mt-1 text-sm text-zinc-600">Valid until {{ $this->check->approved_until->format('j F Y') }}. Tick "I need a courtesy car" when you book a job at a unit.</p>
            @elseif ($this->check->status === DriverCheckStatus::Pending)
                <p class="mt-1 text-sm text-zinc-600">We usually check within a working day and email you.</p>
            @else
                <p class="mt-1 text-sm text-zinc-600">{{ $this->check->rejection_reason }}</p>
            @endif
            @if ($this->check->status !== DriverCheckStatus::Pending)
                <button type="button" wire:click="$set('editing', true)" class="btn btn-secondary mt-4">Send a new check</button>
            @endif
        </div>
    @else
        <form wire:submit="submit" class="card mt-6 space-y-5 p-5">
            <div>
                <label for="fullName" class="label">Name, as on your licence</label>
                <input id="fullName" wire:model="fullName" class="input" autocomplete="name">
                @error('fullName') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="dateOfBirth" class="label">Date of birth</label>
                    <input id="dateOfBirth" type="date" wire:model="dateOfBirth" class="input" autocomplete="bday">
                    @error('dateOfBirth') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="points" class="label">Points on your licence</label>
                    <input id="points" type="number" min="0" max="12" wire:model="points" class="input">
                    @error('points') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </div>
            <div>
                <label for="licenceNumber" class="label">Licence number</label>
                <input id="licenceNumber" wire:model="licenceNumber" class="input uppercase" placeholder="MORGA753116SM9IJ" autocomplete="off">
                <p class="mt-1.5 text-sm text-zinc-500">Section 5 on the front of your photocard.</p>
                @error('licenceNumber') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="checkCode" class="label">DVLA check code</label>
                <input id="checkCode" wire:model="checkCode" class="input" placeholder="Ab12Cd34" autocomplete="off">
                <p class="mt-1.5 text-sm text-zinc-500">Get one from "View or share your driving licence information" on GOV.UK. It lasts 21 days and lets us see your entitlements and points.</p>
                @error('checkCode') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            <div>
                <label for="photo" class="label">Photo of the front of your licence</label>
                <input id="photo" type="file" accept="image/*" wire:model="photo" class="block w-full text-sm">
                <div wire:loading wire:target="photo" class="mt-1.5 text-sm text-zinc-500">Uploading…</div>
                @error('photo') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
            @if ($errors->any())
                <p class="rounded-lg bg-red-50 p-3 text-sm text-red-700" role="alert">Some details need fixing. They're marked in red above.</p>
            @endif
            <button class="btn btn-primary" wire:loading.attr="disabled">Send for checking</button>
            <p class="text-xs text-zinc-500">Only ESIAYI staff see your licence. It's stored privately and used only for courtesy car hire, as our <a href="{{ route('legal.privacy') }}" class="underline" target="_blank">privacy policy</a> explains. Hiring a car is covered by our <a href="{{ route('legal.hire') }}" class="underline" target="_blank">courtesy car hire terms</a>.</p>
        </form>
    @endif
</div>
