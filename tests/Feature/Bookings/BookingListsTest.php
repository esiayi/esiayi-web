<?php

use App\Domain\Accounts\Enums\MemberRole;
use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Bookings\Actions\HoldSlot;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Filament\Partner\Resources\Bookings\Pages\ListBookings as PartnerBookings;
use App\Filament\Resources\Bookings\Pages\ListBookings as AdminBookings;
use App\Models\User;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Livewire\Livewire;

function unitBooking($business, string $time = '2027-03-02 10:00')
{
    $customer = User::factory()->customer()->create();

    return app(HoldSlot::class)($customer, $business->services()->sole(), carFor($customer), ServiceMode::Unit, CarbonImmutable::parse($time, 'Europe/London'));
}

beforeEach(function () {
    atLondonTime('2027-03-01 08:00');
    $unit = ['service_mode' => ServiceMode::Unit, 'unit_address' => '1 Unit Road', 'coverage_miles' => null];
    $this->mine = bookableBusiness($unit, ServiceMode::Unit);
    $this->theirs = bookableBusiness($unit, ServiceMode::Unit);
});

it('shows detailers their own bookings, without holds that ran out', function () {
    $booking = unitBooking($this->mine);
    $expired = unitBooking($this->mine, '2027-03-03 10:00');
    $expired->moveTo(BookingStatus::Expired);
    $other = unitBooking($this->theirs);

    $owner = User::factory()->detailer()->create();
    $this->mine->addMember($owner, MemberRole::Owner);
    $this->actingAs($owner);
    Filament::setCurrentPanel(Filament::getPanel('partner'));
    Filament::setTenant($this->mine);
    Filament::bootCurrentPanel();

    Livewire::test(PartnerBookings::class)
        ->assertCanSeeTableRecords([$booking])
        ->assertCanNotSeeTableRecords([$expired, $other]);
});

it('shows staff every booking', function () {
    $a = unitBooking($this->mine);
    $b = unitBooking($this->theirs);
    actingAsStaff();

    Livewire::test(AdminBookings::class)->assertCanSeeTableRecords([$a, $b]);
});

it('shows only jobs still to come by default', function () {
    $soon = unitBooking($this->mine);
    $done = unitBooking($this->mine, '2027-03-03 10:00');
    atLondonTime('2027-03-03 14:00');
    actingAsStaff();

    Livewire::test(AdminBookings::class)
        ->assertCanNotSeeTableRecords([$soon, $done])
        ->removeTableFilter('upcoming')
        ->assertCanSeeTableRecords([$soon, $done]);
});
