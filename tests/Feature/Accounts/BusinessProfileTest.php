<?php

use App\Domain\Accounts\Enums\DocumentType;
use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Accounts\Jobs\LocateBusinessPostcode;
use App\Domain\Accounts\Models\BusinessDocument;
use App\Filament\Partner\Pages\Tenancy\EditBusinessProfile;
use App\Filament\Partner\Resources\BusinessDocuments\Pages\ManageBusinessDocuments;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

it('tidies the postcode and looks it up again when it changes', function () {
    $business = actingAsDetailer(['service_mode' => ServiceMode::Mobile]);

    Livewire::test(EditBusinessProfile::class)
        ->fillForm(['name' => $business->name, 'base_postcode' => 'e16an', 'coverage_miles' => 10, 'no_run_off_confirmed_at' => true])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($business->refresh()->base_postcode)->toBe('E1 6AN')
        ->and($business->coverage_miles)->toBe(10);
    Queue::assertPushed(LocateBusinessPostcode::class, fn ($job) => $job->business->is($business));
});

it('asks mobile detailers how far they travel', function () {
    actingAsDetailer(['service_mode' => ServiceMode::Mobile]);

    Livewire::test(EditBusinessProfile::class)
        ->fillForm(['coverage_miles' => null, 'no_run_off_confirmed_at' => true])
        ->call('save')
        ->assertHasFormErrors(['coverage_miles' => 'required']);
});

it('stores the coordinates postcodes.io returns', function () {
    $business = actingAsDetailer(['base_postcode' => 'E1 6AN']);
    Http::fake(['api.postcodes.io/postcodes/*' => Http::response(['status' => 200, 'result' => ['latitude' => 51.520847, 'longitude' => -0.074327]])]);

    (new LocateBusinessPostcode($business))->handle();

    expect($business->refresh())
        ->latitude->toBe(51.520847)
        ->longitude->toBe(-0.074327);
    Http::assertSent(fn ($request) => $request->url() === 'https://api.postcodes.io/postcodes/E1%206AN');
});

it('clears the coordinates when postcodes.io does not know the postcode', function () {
    $business = actingAsDetailer(['latitude' => 51.5, 'longitude' => -0.1]);
    Http::fake(['api.postcodes.io/postcodes/*' => Http::response(['status' => 404, 'error' => 'Invalid postcode'], 404)]);

    (new LocateBusinessPostcode($business))->handle();

    expect($business->refresh()->latitude)->toBeNull();
});

it('keeps uploaded documents private, under the business', function () {
    Storage::fake(BusinessDocument::disk());
    $business = actingAsDetailer();

    Livewire::test(ManageBusinessDocuments::class)
        ->callAction('create', data: [
            'type' => DocumentType::PublicLiabilityInsurance->value,
            'path' => UploadedFile::fake()->create('insurance.pdf', 200, 'application/pdf'),
            'expires_at' => now()->addYear()->toDateString(),
            'covers_customer_vehicles' => true,
        ])
        ->assertHasNoActionErrors();

    $document = $business->documents()->sole();
    expect($document->original_name)->toBe('insurance.pdf')
        ->and($document->path)->toStartWith("documents/{$business->id}/")
        ->and($document->uploaded_by)->toBe(auth()->id());
    Storage::disk(BusinessDocument::disk())->assertExists($document->path);
});

it('needs an expiry date for insurance', function () {
    Storage::fake(BusinessDocument::disk());
    actingAsDetailer();

    Livewire::test(ManageBusinessDocuments::class)
        ->callAction('create', data: [
            'type' => DocumentType::PublicLiabilityInsurance->value,
            'path' => UploadedFile::fake()->create('insurance.pdf', 200, 'application/pdf'),
        ])
        ->assertHasActionErrors(['expires_at' => 'required']);
});
