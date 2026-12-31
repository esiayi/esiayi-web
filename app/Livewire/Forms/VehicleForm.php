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
    public const UNSURE = 'unsure';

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
        $vehicle = $user->vehicles()->create($this->validated($user));

        $this->reset();

        return $vehicle;
    }

    /**
     * The car's details for someone without an account yet; it's saved once they sign up at checkout.
     *
     * @return array{registration: string, make: ?string, colour: ?string, year: ?string, size_class: string, size_unsure: bool}
     */
    public function draft(): array
    {
        $attributes = $this->validated(null);

        $this->reset();

        return $attributes;
    }

    /** @return array{registration: string, make: ?string, colour: ?string, year: ?string, size_class: string, size_unsure: bool} */
    private function validated(?User $user): array
    {
        $this->registration = Vehicle::normaliseRegistration($this->registration);

        $this->validate([
            'registration' => ['required', 'regex:/^[A-Z0-9]{2,8}$/', ...($user ? [Rule::unique('customer_vehicles')->where('user_id', $user->id)] : [])],
            'make' => ['nullable', 'string', 'max:40'],
            'colour' => ['nullable', 'string', 'max:30'],
            'year' => ['nullable', 'integer', 'between:1950,'.(now()->year + 1)],
            'sizeClass' => ['required', Rule::in([...array_column(SizeClass::cases(), 'value'), self::UNSURE])],
        ], [
            'registration.unique' => 'You have already added this car.',
            'registration.regex' => 'Enter a UK registration, like AB12 CDE.',
            'sizeClass.required' => 'Choose the size that fits best.',
        ]);

        return [
            'registration' => $this->registration,
            'make' => $this->make ?: null,
            'colour' => $this->colour ?: null,
            'year' => $this->year ?: null,
            // Not sure: priced as the most common size, and the detailer confirms it when they see the car.
            'size_class' => $this->sizeClass === self::UNSURE ? SizeClass::Medium->value : $this->sizeClass,
            'size_unsure' => $this->sizeClass === self::UNSURE,
        ];
    }

    protected function rules(): array
    {
        return ['registration' => ['required', 'string', 'max:10']];
    }
}
