<?php

use App\Filament\Partner\Widgets\PartnerStats;
use App\Filament\Partner\Widgets\SetupChecklist;
use App\Filament\Partner\Widgets\UpcomingJobs;
use App\Filament\Widgets\BookingsChart;
use App\Filament\Widgets\MarketplaceStats;
use App\Filament\Widgets\TodaysJobs;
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

    Livewire::test(MarketplaceStats::class)
        ->assertSeeText('Bookings in the last 7 days')
        ->assertSeeText('£60')
        ->assertSeeText('£9')
        ->assertSeeText('£51');
    Livewire::test(BookingsChart::class)->assertOk();
    Livewire::test(TodaysJobs::class)->assertCanSeeTableRecords([$booking]);
});

it('shows a ready detailer their numbers and upcoming jobs instead of the checklist', function () {
    [$booking] = paidBooking();
    $this->actingAs($booking->business->owners()->first());
    Filament::setCurrentPanel(Filament::getPanel('partner'));
    Filament::setTenant($booking->business);
    Filament::bootCurrentPanel();

    expect(SetupChecklist::canView())->toBeFalse()->and(PartnerStats::canView())->toBeTrue();
    Livewire::test(PartnerStats::class)->assertSeeText('Earnings this week')->assertSeeText('£51');
    Livewire::test(UpcomingJobs::class)->assertCanSeeTableRecords([$booking]);
});

it('shows a new detailer the checklist and nothing else', function () {
    actingAsDetailer();

    expect(SetupChecklist::canView())->toBeTrue()->and(PartnerStats::canView())->toBeFalse();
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
