<?php

namespace Database\Seeders;

use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Catalogue\Enums\SizeClass;
use App\Domain\Catalogue\Models\ServiceCategory;
use App\Domain\Scheduling\Enums\StationKind;
use App\Models\User;
use Illuminate\Database\Seeder;

// Local development only: one detailer with a set-up business, and one customer. Password: password
class LocalDemoSeeder extends Seeder
{
    public function run(): void
    {
        $detailer = User::firstWhere('email', 'detailer@esiayi.local')
            ?? User::factory()->detailer()->create(['name' => 'Demo Detailer', 'email' => 'detailer@esiayi.local']);

        User::firstWhere('email', 'customer@esiayi.local')
            ?? User::factory()->create(['name' => 'Demo Customer', 'email' => 'customer@esiayi.local']);

        if ($detailer->businesses()->exists()) {
            return;
        }

        $business = DetailerBusiness::factory()->approved()->ownedBy($detailer)->create([
            'name' => 'Bright Detailing',
            'slug' => 'bright-detailing',
            'service_mode' => ServiceMode::Both,
            'base_postcode' => 'SW1A 1AA',
            'coverage_km' => 15,
            'phone' => '020 7946 0000',
            'about' => 'Hand valeting and paint care across central London, at your home or our unit in Pimlico.',
        ]);

        $category = fn (string $slug) => ServiceCategory::firstWhere('slug', $slug)->id;

        $petHair = $business->addOns()->create(['name' => 'Pet hair removal', 'price_pence' => 1500, 'duration_min' => 30]);
        $odour = $business->addOns()->create(['name' => 'Odour treatment', 'price_pence' => 2500, 'duration_min' => 30]);

        $valet = $business->services()->create([
            'service_category_id' => $category('full-valet'), 'name' => 'Full valet', 'mode' => ServiceMode::Both,
            'description' => 'Hand wash, wheels, glass, full interior vacuum and wipe-down, dressings.',
        ]);
        foreach ([[SizeClass::Small, 8500, 150], [SizeClass::Medium, 9500, 180], [SizeClass::Large, 11000, 210], [SizeClass::ExtraLarge, 12500, 240]] as [$size, $price, $minutes]) {
            $valet->prices()->create(['size_class' => $size, 'price_pence' => $price, 'duration_min' => $minutes]);
        }
        $valet->addOns()->attach([$petHair->id, $odour->id]);

        $wash = $business->services()->create([
            'service_category_id' => $category('exterior-wash'), 'name' => 'Exterior wash and dry', 'mode' => ServiceMode::Mobile,
        ]);
        foreach ([[SizeClass::Small, 2500, 45], [SizeClass::Medium, 3000, 60], [SizeClass::Large, 3500, 75]] as [$size, $price, $minutes]) {
            $wash->prices()->create(['size_class' => $size, 'price_pence' => $price, 'duration_min' => $minutes]);
        }

        $van = $business->stations()->create(['name' => 'Van 1', 'kind' => StationKind::Van, 'travel_buffer_min' => 30]);
        $van->openingHours()->createMany([
            ['days' => [1, 2, 3, 4, 5], 'opens_at' => '08:00', 'closes_at' => '18:00'],
            ['days' => [6], 'opens_at' => '09:00', 'closes_at' => '14:00'],
        ]);

        $bay = $business->stations()->create(['name' => 'Bay A', 'kind' => StationKind::Bay, 'travel_buffer_min' => 15]);
        $bay->openingHours()->create(['days' => [1, 2, 3, 4, 5, 6], 'opens_at' => '08:30', 'closes_at' => '17:30']);
    }
}
