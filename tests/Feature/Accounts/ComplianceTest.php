<?php

use App\Domain\Accounts\Enums\DocumentType;
use App\Domain\Bookings\Actions\JobProgress;
use App\Domain\Payments\Actions\PayDetailer;
use App\Domain\Payments\Support\PlatformReport;
use App\Filament\Partner\Pages\Tenancy\EditBusinessProfile;
use App\Filament\Partner\Resources\BusinessDocuments\Pages\ManageBusinessDocuments;
use App\Filament\Partner\Widgets\StillNeeded;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    atLondonTime('2027-03-01 08:00');
    Notification::fake();
});

it('does not invent an express request when the customer never ticked it', function () {
    [$booking] = paidBooking();

    expect($booking->express_start_requested_at)->toBeNull();
});

it('asks detailers to confirm their insurance covers customers\' cars', function () {
    Storage::fake(config('filesystems.documents_disk'));
    actingAsDetailer();

    Livewire::test(ManageBusinessDocuments::class)
        ->callAction('create', data: [
            'type' => DocumentType::PublicLiabilityInsurance->value,
            'path' => UploadedFile::fake()->create('policy.pdf', 100, 'application/pdf'),
            'expires_at' => '2028-01-01',
        ])
        ->assertHasActionErrors(['covers_customer_vehicles' => 'accepted']);
});

it('keeps the National Insurance number encrypted and says what HMRC details are missing', function () {
    $business = actingAsDetailer();

    Livewire::test(EditBusinessProfile::class)
        ->fillForm(['coverage_miles' => 5, 'no_run_off_confirmed_at' => true, 'legal_type' => 'sole_trader', 'owner_ni_number' => 'ab 12 34 56 c'])
        ->call('save')
        ->assertHasNoFormErrors();

    $business->refresh();
    expect($business->owner_ni_number)->toBe('AB123456C')
        ->and(DB::table('detailer_businesses')->where('id', $business->id)->value('owner_ni_number'))->not->toContain('AB123456C')
        ->and($business->missingTaxDetails())->toBe(['registered address', 'date of birth']);
    $business->update(['owner_ni_number' => null, 'owner_utr' => '1234567890']);
    expect($business->missingTaxDetails())->toBe(['registered address', 'date of birth']);
    Filament::setTenant($business);
    expect(StillNeeded::canView())->toBeTrue();
    Livewire::test(StillNeeded::class)->assertSee('Add your details for HMRC reporting by 31 December: registered address, date of birth.');
});

it('makes mobile detailers confirm nothing runs into street drains', function () {
    actingAsDetailer(['service_mode' => 'mobile', 'coverage_miles' => 5]);

    Livewire::test(EditBusinessProfile::class)
        ->fillForm(['no_run_off_confirmed_at' => false])
        ->call('save')
        ->assertHasFormErrors(['no_run_off_confirmed_at' => 'accepted']);
});

it('reports each seller\'s payouts and ESIAYI\'s fees to HMRC by quarter', function () {
    [$booking] = paidBooking();
    $booking->business->update(['legal_type' => 'company', 'company_number' => '01234567', 'registered_address' => '1 Unit Road, London']);
    $owner = $booking->business->owners()->first();
    atLondonTime('2027-03-02 09:55');
    app(JobProgress::class)->start($booking, $owner, ['job-photos/b.jpg']);
    app(JobProgress::class)->complete($booking, $owner, ['job-photos/a.jpg']);
    $this->travel(49)->hours();
    app(PayDetailer::class)($booking->refresh());

    $rows = PlatformReport::rows(2027);

    expect($rows)->toHaveCount(1)
        ->and($rows[0])->toBe([
            $booking->business->name, 'Company', '01234567', '', '', '1 Unit Road, London', 2027, 'Q1', 1,
            number_format($booking->detailer_share_pence / 100, 2, '.', ''), '0.00', number_format($booking->fee_pence / 100, 2, '.', ''),
        ]);
});
