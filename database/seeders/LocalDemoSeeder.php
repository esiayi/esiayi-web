<?php

namespace Database\Seeders;

use App\Domain\Accounts\Enums\DocumentType;
use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Accounts\Models\BusinessDocument;
use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Catalogue\Enums\SizeClass;
use App\Domain\Catalogue\Models\ServiceCategory;
use App\Domain\Scheduling\Enums\StationKind;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

// Local development only: two bookable detailers and a customer with a car. Password: password
class LocalDemoSeeder extends Seeder
{
    public function run(): void
    {
        $detailer = User::firstWhere('email', 'detailer@esiayi.local')
            ?? User::factory()->detailer()->create(['name' => 'Demo Detailer', 'email' => 'detailer@esiayi.local']);

        $customer = User::firstWhere('email', 'customer@esiayi.local')
            ?? User::factory()->customer()->create(['name' => 'Demo Customer', 'email' => 'customer@esiayi.local']);

        $customer->vehicles()->firstOrCreate(['registration' => 'AB12CDE'], [
            'make' => 'Ford', 'colour' => 'Silver', 'year' => 2019, 'size_class' => SizeClass::Medium,
        ]);

        if ($detailer->businesses()->exists()) {
            return;
        }

        $category = fn (string $slug) => ServiceCategory::firstWhere('slug', $slug)->id;

        $bright = $this->business($detailer, [
            'name' => 'Bright Detailing',
            'slug' => 'bright-detailing',
            'service_mode' => ServiceMode::Both,
            'base_postcode' => 'SW1A 1AA',
            'latitude' => 51.501009,
            'longitude' => -0.141588,
            'coverage_miles' => 8,
            'unit_address' => '14 Warwick Way, Pimlico, London',
            'phone' => '020 7946 0000',
            'about' => 'Hand valeting and paint care across central London, at your home or our unit in Pimlico.',
        ]);

        $petHair = $bright->addOns()->create(['name' => 'Pet hair removal', 'price_pence' => 1500, 'duration_min' => 30]);
        $odour = $bright->addOns()->create(['name' => 'Odour treatment', 'price_pence' => 2500, 'duration_min' => 30]);

        $valet = $bright->services()->create([
            'service_category_id' => $category('full-valet'), 'name' => 'Full valet', 'mode' => ServiceMode::Both,
            'description' => 'Hand wash, wheels, glass, full interior vacuum and wipe-down, dressings.',
        ]);
        $this->prices($valet, [[SizeClass::Small, 8500, 150], [SizeClass::Medium, 9500, 180], [SizeClass::Large, 11000, 210], [SizeClass::ExtraLarge, 12500, 240]]);
        $valet->addOns()->attach([$petHair->id, $odour->id]);

        $wash = $bright->services()->create([
            'service_category_id' => $category('exterior-wash'), 'name' => 'Exterior wash and dry', 'mode' => ServiceMode::Mobile,
        ]);
        $this->prices($wash, [[SizeClass::Small, 2500, 45], [SizeClass::Medium, 3000, 60], [SizeClass::Large, 3500, 75]]);

        $van = $bright->stations()->create(['name' => 'Van 1', 'kind' => StationKind::Van, 'travel_buffer_min' => 30]);
        $van->openingHours()->createMany([
            ['days' => [1, 2, 3, 4, 5], 'opens_at' => '08:00', 'closes_at' => '18:00'],
            ['days' => [6], 'opens_at' => '09:00', 'closes_at' => '14:00'],
        ]);
        $bay = $bright->stations()->create(['name' => 'Bay A', 'kind' => StationKind::Bay, 'travel_buffer_min' => 15]);
        $bay->openingHours()->create(['days' => [1, 2, 3, 4, 5, 6], 'opens_at' => '08:30', 'closes_at' => '17:30']);

        $gleamOwner = User::firstWhere('email', 'gleam@esiayi.local')
            ?? User::factory()->detailer()->create(['name' => 'Gleam Owner', 'email' => 'gleam@esiayi.local']);

        $gleam = $this->business($gleamOwner, [
            'name' => 'Gleam Mobile Valeting',
            'slug' => 'gleam-mobile-valeting',
            'service_mode' => ServiceMode::Mobile,
            'base_postcode' => 'E1 6AN',
            'latitude' => 51.520847,
            'longitude' => -0.074327,
            'coverage_miles' => 6,
            'about' => 'Two vans covering East and Central London, seven days a week.',
        ]);

        $gleamValet = $gleam->services()->create([
            'service_category_id' => $category('full-valet'), 'name' => 'Mini valet', 'mode' => ServiceMode::Mobile,
            'description' => 'Wash, wheels, quick vacuum and glass.',
        ]);
        $this->prices($gleamValet, [[SizeClass::Small, 4500, 90], [SizeClass::Medium, 5000, 90], [SizeClass::Large, 6000, 120], [SizeClass::Van, 7000, 120]]);

        foreach (['Van 1', 'Van 2'] as $name) {
            $gleam->stations()->create(['name' => $name, 'kind' => StationKind::Van, 'travel_buffer_min' => 20])
                ->openingHours()->create(['days' => [1, 2, 3, 4, 5, 6, 7], 'opens_at' => '07:00', 'closes_at' => '19:00']);
        }
    }

    private function business(User $owner, array $attributes): DetailerBusiness
    {
        $business = DetailerBusiness::factory()->approved()->ownedBy($owner)->create([
            ...$attributes,
            // Stands in for Stripe onboarding, which isn't built yet.
            'payouts_enabled' => true,
        ]);

        $path = "documents/{$business->id}/public-liability-insurance.pdf";
        Storage::disk(BusinessDocument::disk())->put($path, "%PDF-1.4\n% Demo certificate\n");
        $business->documents()->create([
            'type' => DocumentType::PublicLiabilityInsurance,
            'path' => $path,
            'original_name' => 'public-liability-insurance.pdf',
            'expires_at' => now()->addYear(),
            'uploaded_by' => $owner->id,
        ]);

        return $business;
    }

    private function prices($service, array $rows): void
    {
        foreach ($rows as [$size, $price, $minutes]) {
            $service->prices()->create(['size_class' => $size, 'price_pence' => $price, 'duration_min' => $minutes]);
        }
    }
}
