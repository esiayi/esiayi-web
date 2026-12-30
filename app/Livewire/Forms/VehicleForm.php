<?php

namespace App\Livewire\Forms;

use App\Domain\Catalogue\Enums\SizeClass;
use App\Domain\Vehicles\Models\Vehicle;
use App\Domain\Vehicles\Support\Dvla;
use App\Models\User;
use Illuminate\Validation\Rule;
use Livewire\Form;

class VehicleForm extends Form
{
    public string $registration = '';

    public string $make = '';

    public string $colour = '';

    public string $year = '';

    public string $sizeClass = '';

    public ?string $lookupMessage = null;

    public function lookUp(): void
    {
        $this->validateOnly('registration');
        $found = Dvla::lookup($this->registration);

        if ($found === null) {
            $this->lookupMessage = Dvla::isConfigured() ? "We couldn't find that registration. Add the details below." : null;

            return;
        }

        $this->make = ucwords(strtolower((string) $found['make']));
        $this->colour = ucfirst(strtolower((string) $found['colour']));
        $this->year = (string) ($found['year'] ?? '');
        $this->lookupMessage = null;
    }

    public function store(User $user): Vehicle
    {
        $this->registration = Vehicle::normaliseRegistration($this->registration);

        $this->validate([
            'registration' => ['required', 'regex:/^[A-Z0-9]{2,8}$/', Rule::unique('customer_vehicles')->where('user_id', $user->id)],
            'make' => ['nullable', 'string', 'max:40'],
            'colour' => ['nullable', 'string', 'max:30'],
            'year' => ['nullable', 'integer', 'between:1950,'.(now()->year + 1)],
            'sizeClass' => ['required', Rule::enum(SizeClass::class)],
        ], [
            'registration.unique' => 'You have already added this car.',
            'registration.regex' => 'Enter a UK registration, like AB12 CDE.',
            'sizeClass.required' => 'Choose the size that fits best.',
        ]);

        $vehicle = $user->vehicles()->create([
            'registration' => $this->registration,
            'make' => $this->make ?: null,
            'colour' => $this->colour ?: null,
            'year' => $this->year ?: null,
            'size_class' => $this->sizeClass,
        ]);

        $this->reset();

        return $vehicle;
    }

    protected function rules(): array
    {
        return ['registration' => ['required', 'string', 'max:10']];
    }
}
