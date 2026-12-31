<?php

namespace App\Livewire;

use App\Actions\Fortify\CreateNewUser;
use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Bookings\Actions\HoldSlot;
use App\Domain\Bookings\Exceptions\BookingNotAllowed;
use App\Domain\Bookings\Exceptions\SlotTaken;
use App\Domain\Bookings\Support\Availability;
use App\Domain\Bookings\Support\Quote;
use App\Domain\Catalogue\Models\Service;
use App\Domain\Fleet\Support\FleetAvailability;
use App\Domain\Vehicles\Models\Vehicle;
use App\Livewire\Forms\VehicleForm;
use App\Models\User;
use App\Support\Postcodes;
use App\Support\Sms\PhoneNumber;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class BookService extends Component
{
    private const DAYS_SHOWN = 14;

    /** Set by a detailer's own booking link, so customers they bring in count as their clients. */
    public const OWN_LINK_SESSION = 'own_link_business_id';

    #[Locked]
    public int $businessId;

    /** The base service; a level is chosen with $levelId. */
    #[Locked]
    public int $serviceId;

    public int $levelId = 0;

    public ?int $vehicleId = null;

    public string $mode = '';

    /** @var list<int> */
    public array $addOnIds = [];

    public int $week = 0;

    public string $date = '';

    public string $startsAt = '';

    public string $addressLine1 = '';

    public string $addressLine2 = '';

    public string $town = '';

    public string $postcode = '';

    public string $notes = '';

    /** A UK mobile for texts on the day. */
    public string $phone = '';

    public bool $courtesyCar = false;

    public bool $addingVehicle = false;

    public VehicleForm $vehicleForm;

    /**
     * A guest's car, kept here until they create an account or sign in at checkout. Only set on the server.
     *
     * @var array{registration: string, make: ?string, colour: ?string, year: ?string, size_class: string}|null
     */
    #[Locked]
    public ?array $guestVehicle = null;

    public bool $needsAccount = false;

    public string $accountMode = 'new';

    /** @var array{name: string, email: string, password: string, terms: bool} */
    public array $account = ['name' => '', 'email' => '', 'password' => '', 'terms' => false];

    public function mount(DetailerBusiness $business, Service $service): void
    {
        $base = $service->parent_service_id ? $service->parent : $service;
        abort_unless($base->is_active && $service->is_active && $business->isBookable(), 404);

        $this->businessId = $business->id;
        $this->serviceId = $base->id;
        $this->levelId = $service->id;

        $modes = $this->modes();
        $this->mode = count($modes) === 1 ? $modes[0]->value : '';
        $this->vehicleId = auth()->user()?->vehicles()->latest('id')->value('id');
        $this->phone = PhoneNumber::ukMobile(auth()->user()?->phone) ? auth()->user()->phone : '';
        $this->addingVehicle = $this->vehicleId === null;
        $this->postcode = session('search.postcode', '');

        if ($again = request()->query('again')) {
            $this->prefillFrom((string) $again);
        }
    }

    /** "Book again": the same car, place and extras as an earlier booking of this customer's. */
    private function prefillFrom(string $reference): void
    {
        $previous = auth()->user()?->bookings()->with('items')->where('reference', $reference)->where('detailer_business_id', $this->businessId)->first();

        if ($previous === null) {
            return;
        }

        if ($previous->customer_vehicle_id && auth()->user()->vehicles()->whereKey($previous->customer_vehicle_id)->exists()) {
            $this->vehicleId = $previous->customer_vehicle_id;
            $this->addingVehicle = false;
        }

        if (in_array($previous->mode, $this->modes(), true)) {
            $this->mode = $previous->mode->value;
        }

        $this->addOnIds = $previous->items->pluck('add_on_id')->filter()->intersect($this->addOns->pluck('id'))->values()->all();
        $this->addressLine1 = (string) $previous->address_line_1;
        $this->addressLine2 = (string) $previous->address_line_2;
        $this->town = (string) $previous->town;
        $this->postcode = (string) ($previous->postcode ?: $this->postcode);
    }

    public function render()
    {
        return view('livewire.book-service')->title('Book '.$this->service->name);
    }

    #[Computed]
    public function business(): DetailerBusiness
    {
        return DetailerBusiness::findOrFail($this->businessId);
    }

    /** The level being booked: the base service or one of its levels. */
    #[Computed]
    public function service(): Service
    {
        return $this->levelOptions->firstWhere('id', $this->levelId) ?? $this->levelOptions->first();
    }

    /** @return Collection<int, Service> the base service first, then its bookable levels */
    #[Computed]
    public function levelOptions(): Collection
    {
        return Service::with(['prices', 'business', 'parent'])
            ->where(fn ($q) => $q->whereKey($this->serviceId)->orWhere('parent_service_id', $this->serviceId))
            ->where('is_active', true)
            ->orderByRaw('parent_service_id is not null')
            ->orderBy('id')
            ->get();
    }

    /** Extras belong to the base service and go with every level. @return Collection<int, \App\Domain\Catalogue\Models\AddOn> */
    #[Computed]
    public function addOns(): Collection
    {
        return Service::findOrFail($this->serviceId)->addOns()->where('add_ons.is_active', true)->orderBy('add_ons.name')->get();
    }

    /** @return Collection<int, Vehicle> */
    #[Computed]
    public function vehicles(): Collection
    {
        if ($user = auth()->user()) {
            return $user->vehicles()->orderByDesc('id')->get();
        }

        return $this->guestVehicle ? collect([(new Vehicle($this->guestVehicle))->setAttribute('id', 0)]) : collect();
    }

    #[Computed]
    public function vehicle(): ?Vehicle
    {
        return $this->vehicles->firstWhere('id', $this->vehicleId);
    }

    /** @return list<ServiceMode> */
    public function modes(): array
    {
        return array_values(array_filter(
            [ServiceMode::Mobile, ServiceMode::Unit],
            fn (ServiceMode $m) => $this->service->mode->allows($m) && $this->business->service_mode->allows($m),
        ));
    }

    #[Computed]
    public function quote(): ?Quote
    {
        if (! $this->vehicle) {
            return null;
        }

        try {
            return Quote::make($this->service, $this->vehicle->size_class, $this->addOnIds);
        } catch (BookingNotAllowed) {
            return null;
        }
    }

    /** @return array<string, array<string, list<int>>> local date => starts, for the week shown */
    #[Computed]
    public function days(): array
    {
        $mode = ServiceMode::tryFrom($this->mode);

        if (! $this->quote || ! $mode) {
            return [];
        }

        $first = CarbonImmutable::now(config('app.display_timezone'))->startOfDay()->addDays($this->week * self::DAYS_SHOWN);

        return Availability::for($this->business, $mode)->between($first->toDateString(), $first->addDays(self::DAYS_SHOWN - 1)->toDateString(), $this->quote->durationMin());
    }

    /** @return array<string, list<string>> "Morning" => UTC ISO starts */
    #[Computed]
    public function times(): array
    {
        $starts = array_keys($this->days[$this->date] ?? []);

        return collect($starts)->groupBy(function (string $iso) {
            $hour = CarbonImmutable::parse($iso)->setTimezone(config('app.display_timezone'))->hour;

            return $hour < 12 ? 'Morning' : ($hour < 17 ? 'Afternoon' : 'Evening');
        })->map->all()->all();
    }

    /**
     * Whether a courtesy car can go with the chosen time: unit jobs only, with an approved driver check and a free car.
     *
     * @return array{show: bool, available: bool, reason: ?string}
     */
    #[Computed]
    public function carOffer(): array
    {
        if (! config('fleet.enabled') || $this->mode !== ServiceMode::Unit->value) {
            return ['show' => false, 'available' => false, 'reason' => null];
        }

        if (! $this->startsAt || ! $this->quote) {
            return ['show' => true, 'available' => false, 'reason' => 'Pick a time to see if a car is free.'];
        }

        $start = CarbonImmutable::parse($this->startsAt);

        if (! auth()->check()) {
            return ['show' => true, 'available' => false, 'reason' => 'needs-account'];
        }

        if (! auth()->user()->latestDriverCheck()?->isValidOn($start)) {
            return ['show' => true, 'available' => false, 'reason' => 'needs-check'];
        }

        if (FleetAvailability::freeCars($start, $start->addMinutes($this->quote->durationMin()))->isEmpty()) {
            return ['show' => true, 'available' => false, 'reason' => 'No courtesy car is free at that time.'];
        }

        return ['show' => true, 'available' => true, 'reason' => null];
    }

    public function updated(string $property): void
    {
        if (in_array($property, ['mode', 'startsAt', 'date', 'vehicleId', 'week', 'courtesyCar', 'levelId'], true) || str_starts_with($property, 'addOnIds')) {
            unset($this->carOffer);
            if (! $this->carOffer['available']) {
                $this->courtesyCar = false;
            }
        }

        if (in_array($property, ['vehicleId', 'mode', 'week', 'levelId'], true) || str_starts_with($property, 'addOnIds')) {
            $this->startsAt = '';
            if ($property !== 'week' && isset($this->days[$this->date]) === false) {
                $this->date = '';
            }
        }

        if ($property === 'date') {
            $this->startsAt = '';
        }

        if ($property === 'week') {
            $this->date = '';
        }
    }

    public function lookUpRegistration(): void
    {
        $this->vehicleForm->lookUp();
    }

    public function saveVehicle(): void
    {
        if ($user = auth()->user()) {
            $this->vehicleId = $this->vehicleForm->store($user)->id;
        } else {
            $this->guestVehicle = $this->vehicleForm->draft();
            $this->vehicleId = 0;
        }
        unset($this->vehicles, $this->vehicle, $this->quote, $this->days, $this->times);
        $this->addingVehicle = false;
        $this->startsAt = '';
    }

    public function hold(HoldSlot $holdSlot)
    {
        $mobile = $this->mode === ServiceMode::Mobile->value;

        $this->validate([
            'vehicleId' => ['required'],
            'mode' => ['required'],
            'startsAt' => ['required', 'date'],
            'addressLine1' => [$mobile ? 'required' : 'nullable', 'string', 'max:120'],
            'addressLine2' => ['nullable', 'string', 'max:120'],
            'town' => ['nullable', 'string', 'max:60'],
            'postcode' => [$mobile ? 'required' : 'nullable', 'regex:'.Postcodes::PATTERN],
            'notes' => ['nullable', 'string', 'max:500'],
            'phone' => ['nullable', 'string', 'max:30', function (string $attribute, mixed $value, \Closure $fail) {
                if (filled($value) && PhoneNumber::ukMobile($value) === null) {
                    $fail('Enter a UK mobile number, like 07700 900123.');
                }
            }],
        ], [
            'vehicleId.required' => 'Choose a car.',
            'mode.required' => 'Choose where the job happens.',
            'startsAt.required' => 'Pick a time.',
            'addressLine1.required' => 'Add the address where the car will be.',
            'postcode.required' => 'Add the postcode.',
            'postcode.regex' => 'Enter a UK postcode, like SW1A 1AA.',
        ]);

        if (! auth()->check()) {
            $this->needsAccount = true;

            return null;
        }

        $key = 'hold:'.auth()->id();
        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->addError('hold', 'Too many tries. Wait a few minutes and try again.');

            return null;
        }
        RateLimiter::hit($key, 600);

        if (filled($this->phone) && auth()->user()->phone !== trim($this->phone)) {
            auth()->user()->update(['phone' => trim($this->phone)]);
        }

        try {
            $booking = $holdSlot(
                customer: auth()->user(),
                service: $this->service,
                vehicle: auth()->user()->vehicles()->findOrFail($this->vehicleId),
                mode: ServiceMode::from($this->mode),
                startsAt: CarbonImmutable::parse($this->startsAt),
                addOnIds: $this->addOnIds,
                address: ['address_line_1' => $this->addressLine1, 'address_line_2' => $this->addressLine2, 'town' => $this->town, 'postcode' => $this->postcode],
                notes: $this->notes,
                courtesyCar: $this->courtesyCar && $this->mode === ServiceMode::Unit->value,
                viaOwnLink: (int) session(self::OWN_LINK_SESSION) === $this->businessId,
            );
        } catch (SlotTaken $e) {
            $this->startsAt = '';
            unset($this->days, $this->times);
            $this->addError('startsAt', $e->getMessage());

            return null;
        } catch (BookingNotAllowed $e) {
            $this->addError('hold', $e->getMessage());

            return null;
        }

        return $this->redirectRoute('bookings.show', $booking);
    }

    /** A guest creates their account at checkout, then the time they picked is held for them. */
    public function createAccountAndHold(CreateNewUser $creator, HoldSlot $holdSlot)
    {
        try {
            $user = $creator->create([
                'name' => $this->account['name'],
                'email' => $this->account['email'],
                'password' => $this->account['password'],
                'password_confirmation' => $this->account['password'],
                'terms' => $this->account['terms'] ? '1' : '',
            ]);
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $this->addError("account.{$field}", $messages[0]);
            }

            return null;
        }

        event(new Registered($user));
        Auth::login($user);

        return $this->holdFor($user, $holdSlot);
    }

    /** A guest who already has an account signs in at checkout, then the time they picked is held for them. */
    public function signInAndHold(HoldSlot $holdSlot)
    {
        $this->validate([
            'account.email' => ['required', 'email'],
            'account.password' => ['required', 'string'],
        ], [
            'account.email.required' => 'Enter your email.',
            'account.email.email' => 'Enter a valid email.',
            'account.password.required' => 'Enter your password.',
        ]);

        $key = 'checkout-login:'.Str::lower($this->account['email']).'|'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 5)) {
            $this->addError('account.email', 'Too many tries. Wait a minute and try again.');

            return null;
        }

        if (! Auth::attempt(['email' => $this->account['email'], 'password' => $this->account['password']])) {
            RateLimiter::hit($key, 60);
            $this->addError('account.email', "That email and password don't match an account.");

            return null;
        }

        RateLimiter::clear($key);

        return $this->holdFor(auth()->user(), $holdSlot);
    }

    private function holdFor(User $user, HoldSlot $holdSlot)
    {
        session()->regenerate();

        if ($this->guestVehicle) {
            $this->vehicleId = $user->vehicles()->firstOrCreate(['registration' => $this->guestVehicle['registration']], $this->guestVehicle)->id;
            $this->guestVehicle = null;
        }

        unset($this->vehicles, $this->vehicle, $this->quote, $this->carOffer);
        $this->needsAccount = false;
        $this->account['password'] = '';

        return $this->hold($holdSlot);
    }
}
