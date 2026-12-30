<?php

namespace App\Livewire;

use App\Livewire\Forms\VehicleForm;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Your cars')]
class ManageVehicles extends Component
{
    public VehicleForm $vehicleForm;

    public bool $adding = false;

    #[Computed]
    public function vehicles(): Collection
    {
        return auth()->user()->vehicles()->orderBy('registration')->get();
    }

    public function lookUpRegistration(): void
    {
        $this->vehicleForm->lookUp();
    }

    public function save(): void
    {
        $this->vehicleForm->store(auth()->user());
        $this->adding = false;
        unset($this->vehicles);
    }

    public function remove(int $id): void
    {
        auth()->user()->vehicles()->whereKey($id)->delete();
        unset($this->vehicles);
    }
}
