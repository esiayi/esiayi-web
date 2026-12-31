<?php

use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Payments\Actions\PayDetailer;
use App\Domain\Payments\Support\JobEarnings;
use App\Domain\Scheduling\Models\TimeOff;
use App\Filament\Partner\Pages\Calendar;
use App\Filament\Partner\Pages\Dashboard;
use App\Filament\Partner\Pages\Payouts;
use App\Filament\Support\Ui;
use App\Support\TaxQuarter;
use Carbon\CarbonImmutable;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    atLondonTime('2027-03-01 08:00');
    Notification::fake();
    [$this->booking, $this->stripe] = paidBooking();
    $this->business = $this->booking->business;
    $this->actingAs($this->business->owners()->first());
    Filament::setCurrentPanel(Filament::getPanel('partner'));
    Filament::setTenant($this->business);
    Filament::bootCurrentPanel();
});

it('shows the week\'s jobs on the calendar and moves between weeks and days', function () {
    TimeOff::create(['detailer_business_id' => $this->business->id, 'starts_at' => CarbonImmutable::parse('2027-03-04 09:00', 'Europe/London'), 'ends_at' => CarbonImmutable::parse('2027-03-04 17:00', 'Europe/London'), 'reason' => 'Dentist']);

    Livewire::test(Calendar::class)
        ->assertSeeText('1 to 7 Mar 2027')
        ->assertSee(Ui::formatPlate($this->booking->vehicle_registration))
        ->assertSeeText('10:00 to')
        ->assertSeeText('Dentist')
        ->call('next')
        ->assertSeeText('8 to 14 Mar 2027')
        ->assertDontSee(Ui::formatPlate($this->booking->vehicle_registration))
        ->call('showDay', '2027-03-02')
        ->assertSet('mode', 'day')
        ->assertSeeText('Tuesday 2 March 2027')
        ->assertSee(Ui::formatPlate($this->booking->vehicle_registration));
});

it('gives detailers a tab bar on phones', function () {
    $this->get(Dashboard::getUrl())
        ->assertOk()
        ->assertSee('esy-bottom-nav', false)
        ->assertSeeText('Calendar')
        ->assertSeeText('Money');
});

it('breaks each job\'s money down and follows it until it is paid', function () {
    expect(JobEarnings::for($this->booking)->state)->toBe(JobEarnings::UPCOMING);

    Livewire::test(Payouts::class)
        ->assertCanSeeTableRecords([$this->booking])
        ->assertSeeText('Booked')
        ->assertSeeText('£60')
        ->assertSeeText('−£9')
        ->assertSeeText('£51');

    atLondonTime('2027-03-02 14:00');
    $this->booking->update(['status' => BookingStatus::Completed, 'completed_at' => now()]);
    $earnings = JobEarnings::for($this->booking->refresh());
    expect($earnings->state)->toBe(JobEarnings::DUE)
        ->and($earnings->youGet)->toBe(5100)
        ->and($earnings->dueAt->toDateTimeString())->toBe(now()->addHours(48)->toDateTimeString());

    Livewire::test(Payouts::class)->assertSeeText('Due')->assertSeeText('Thu 4 Mar, 14:00');

    app(PayDetailer::class)($this->booking->refresh());

    Livewire::test(Payouts::class)->assertSeeText('Paid')->assertSeeText('2 Mar 2027');
    expect(Payouts::statementRow($this->booking->refresh()->load(['payment', 'payout', 'topUps', 'issues', 'business', 'service.parent'])))
        ->toBe(['2027-03-02', $this->booking->reference, $this->booking->service->name, $this->booking->vehicle_registration, '60.00', '9.00', '0.00', '0.00', '51.00', 'Paid', '2027-03-02', $this->booking->payout->stripe_transfer_id]);
});

it('works out UK tax quarters', function () {
    expect(TaxQuarter::containing(CarbonImmutable::parse('2027-03-02 10:00', 'Europe/London')))->toBe('2026-4')
        ->and(TaxQuarter::containing(CarbonImmutable::parse('2026-04-05 23:00', 'Europe/London')))->toBe('2025-4')
        ->and(TaxQuarter::containing(CarbonImmutable::parse('2026-04-06 00:30', 'Europe/London')))->toBe('2026-1')
        ->and(TaxQuarter::label('2026-3'))->toBe('6 Oct 2026 to 5 Jan 2027');
});
