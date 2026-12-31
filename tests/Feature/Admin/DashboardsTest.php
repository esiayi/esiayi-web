<?php

use App\Domain\Bookings\Actions\ReportProblem;
use App\Filament\Partner\Widgets\LatestReview;
use App\Filament\Partner\Widgets\PartnerStats;
use App\Filament\Partner\Widgets\SetupChecklist;
use App\Filament\Partner\Widgets\TodayHero;
use App\Filament\Partner\Widgets\UpcomingJobs;
use App\Filament\Resources\Bookings\Pages\ListBookings;
use App\Filament\Support\Ui;
use App\Filament\Widgets\BookingsChart;
use App\Filament\Widgets\MarketplaceStats;
use App\Filament\Widgets\NeedsAttention;
use App\Filament\Widgets\OpsHero;
use App\Filament\Widgets\RecentActivity;
use App\Filament\Widgets\TodaysJobs;
use App\Filament\Widgets\TopDetailers;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;

beforeEach(function () {
    atLondonTime('2027-03-01 08:00');
    Notification::fake();
});

it('gives staff the week in numbers and today\'s jobs', function () {
    [$booking] = paidBooking();
    atLondonTime('2027-03-02 07:00');
    actingAsStaff();

    Livewire::test(OpsHero::class)
        ->assertSeeText('1 job today')
        ->assertSeeText('£60 taken in the last 7 days')
        ->assertSeeText('£51');
    Livewire::test(MarketplaceStats::class)
        ->assertSeeText('Takings')
        ->assertSeeText('£60')
        ->assertSeeText('ESIAYI earned')
        ->assertSeeText('£9');
    Livewire::test(BookingsChart::class)->assertOk();
    Livewire::test(TodaysJobs::class)
        ->assertSee(Ui::formatPlate($booking->vehicle_registration))
        ->assertSeeText($booking->business->name);
    Livewire::test(TopDetailers::class)->assertSeeText($booking->business->name)->assertSeeText('£60');
    Livewire::test(RecentActivity::class)->assertSeeText($booking->reference)->assertSeeText('confirmed');
});

it('lists what needs a decision and says all clear when nothing does', function () {
    actingAsStaff();
    Livewire::test(NeedsAttention::class)->assertSeeText('All clear');

    [$booking] = paidBooking();
    $booking->update(['status' => 'completed', 'completed_at' => now()]);
    app(ReportProblem::class)($booking->refresh(), $booking->customer, 'Wheels still dirty');

    Livewire::test(NeedsAttention::class)->assertSeeText('Problems reported')->assertDontSeeText('All clear');
});

it('counts bookings in the list tabs', function () {
    [$booking] = paidBooking();
    atLondonTime('2027-03-02 07:00');
    actingAsStaff();

    Livewire::test(ListBookings::class)
        ->assertCanSeeTableRecords([$booking])
        ->set('activeTab', 'done')
        ->assertCanNotSeeTableRecords([$booking])
        ->set('activeTab', 'today')
        ->assertCanSeeTableRecords([$booking]);
});

it('shows a ready detailer their next job, earnings and upcoming jobs instead of the checklist', function () {
    [$booking] = paidBooking();
    $this->actingAs($booking->business->owners()->first());
    Filament::setCurrentPanel(Filament::getPanel('partner'));
    Filament::setTenant($booking->business);
    Filament::bootCurrentPanel();

    expect(SetupChecklist::canView())->toBeFalse()->and(PartnerStats::canView())->toBeTrue();
    Livewire::test(TodayHero::class)
        ->assertSeeText('Next job')
        ->assertSeeText('Tomorrow')
        ->assertSeeText('Start job')
        ->assertSeeText('£51');
    Livewire::test(PartnerStats::class)->assertSeeText('Earnings this week')->assertSeeText('£51');
    Livewire::test(UpcomingJobs::class)->assertSee(Ui::formatPlate($booking->vehicle_registration));
    Livewire::test(LatestReview::class)->assertSeeText('Reviews show here after your first finished job.');
});

it('shows a new detailer the checklist and nothing else', function () {
    actingAsDetailer();

    expect(SetupChecklist::canView())->toBeTrue()->and(PartnerStats::canView())->toBeFalse();
    Livewire::test(TodayHero::class)->assertSeeText('setup steps done');
});

it('links each unfinished setup step to the page that finishes it', function () {
    actingAsDetailer();

    Livewire::test(SetupChecklist::class)
        ->assertSeeHtml('href="'.Filament::getTenantProfileUrl().'"')
        ->assertSeeHtml('/documents"')
        ->assertSeeHtml('/services"')
        ->assertSeeHtml('/stations"')
        ->assertSeeHtml('/payouts"');
});

it('writes number plates the way they look on the car', function () {
    expect(Ui::formatPlate('ab12cde'))->toBe('AB12 CDE')
        ->and(Ui::formatPlate('A1'))->toBe('A1')
        ->and(Ui::initials('Bright Detailing Ltd'))->toBe('BL')
        ->and(Ui::avatarDataUri('Demo Staff'))->toStartWith('data:image/svg+xml;base64,');
});
