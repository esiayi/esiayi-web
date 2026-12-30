<?php

namespace App\Livewire;

use App\Domain\Fleet\Enums\DriverCheckStatus;
use App\Domain\Fleet\Models\DriverCheck;
use App\Domain\Payments\Support\Staff;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

/** The customer sends their licence once; ESIAYI staff check it against the insurer's rules. */
#[Title('Driver check')]
class DriverCheckForm extends Component
{
    use WithFileUploads;

    public string $fullName = '';

    public string $dateOfBirth = '';

    public string $licenceNumber = '';

    public string $checkCode = '';

    public int $points = 0;

    public $photo;

    public bool $editing = false;

    public function mount(): void
    {
        abort_unless(config('fleet.enabled'), 404);
        $this->fullName = auth()->user()->name;
    }

    #[Computed]
    public function check(): ?DriverCheck
    {
        return auth()->user()->latestDriverCheck();
    }

    public function submit(): void
    {
        $this->licenceNumber = strtoupper(preg_replace('/\s+/', '', $this->licenceNumber));
        $this->checkCode = preg_replace('/\s+/', '', $this->checkCode);

        $this->validate([
            'fullName' => ['required', 'string', 'max:120'],
            'dateOfBirth' => ['required', 'date', 'before:-17 years'],
            'licenceNumber' => ['required', 'regex:/^[A-Z9]{5}[0-9]{6}[A-Z9]{2}[0-9A-Z]{3}$/'],
            'checkCode' => ['required', 'alpha_num', 'size:8'],
            'points' => ['required', 'integer', 'between:0,12'],
            'photo' => ['required', 'image', 'max:10240'],
        ], [
            'licenceNumber.regex' => 'Enter the 16 characters from section 5 of your photocard licence.',
            'checkCode.size' => 'Check codes are 8 characters, like Ab12Cd34.',
            'dateOfBirth.before' => 'You need to be old enough to drive.',
        ]);

        $check = auth()->user()->driverChecks()->create([
            'full_name' => $this->fullName,
            'date_of_birth' => $this->dateOfBirth,
            'licence_number' => $this->licenceNumber,
            'check_code' => $this->checkCode,
            'points_declared' => $this->points,
            'licence_photo_path' => $this->photo->store('licences/'.auth()->id(), DriverCheck::disk()),
            'status' => DriverCheckStatus::Pending,
        ]);

        Staff::alert('Driver check to review', ["{$check->full_name} sent their licence for a courtesy car. Check it in the admin panel."]);

        $this->reset('licenceNumber', 'checkCode', 'points', 'photo', 'editing');
        unset($this->check);
    }

    public function render()
    {
        return view('livewire.driver-check-form', ['rules' => config('fleet.driver_rules')]);
    }
}
