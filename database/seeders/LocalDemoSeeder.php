<?php

namespace Database\Seeders;

use App\Domain\Accounts\Enums\DocumentType;
use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Accounts\Models\BusinessDocument;
use App\Domain\Accounts\Models\DetailerBusiness;
use App\Domain\Bookings\Enums\BookingStatus;
use App\Domain\Bookings\Models\Booking;
use App\Domain\Catalogue\Enums\SizeClass;
use App\Domain\Catalogue\Models\ServiceCategory;
use App\Domain\Fleet\Enums\DriverCheckStatus;
use App\Domain\Fleet\Models\DriverCheck;
use App\Domain\Fleet\Models\FleetVehicle;
use App\Domain\Payments\Enums\PaymentStatus;
use App\Domain\Reviews\Models\Review;
use App\Domain\Scheduling\Enums\StationKind;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

// Local development only: two bookable detailers, a customer with a car, a paid booking starting soon and a reviewed one. Password: password
class LocalDemoSeeder extends Seeder
{
    public function run(): void
    {
        $detailer = User::firstWhere('email', 'detailer@esiayi.local')
            ?? User::factory()->detailer()->create(['name' => 'Demo Detailer', 'email' => 'detailer@esiayi.local', 'phone' => '07700 900456']);

        // A staff login for the admin panel, so trying it locally doesn't need the real admin password.
        User::firstWhere('email', 'staff@esiayi.local')
            ?? User::factory()->staff()->create(['name' => 'Demo Staff', 'email' => 'staff@esiayi.local', 'app_authentication_secret' => null]);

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
        $advanced = $valet->levels()->create(['level_name' => 'Advanced', 'description' => 'Everything in the full valet, plus a one-stage machine polish and a hand-applied wax.']);
        $this->prices($advanced, [[SizeClass::Small, 13500, 240], [SizeClass::Medium, 14500, 270], [SizeClass::Large, 16000, 300], [SizeClass::ExtraLarge, 17500, 330]]);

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

        $car = $customer->vehicles()->first();

        FleetVehicle::create(['registration' => 'EY24CAR', 'make_model' => 'Toyota Yaris Hybrid', 'gearbox' => 'automatic', 'seats' => 5, 'fuel_type' => 'hybrid', 'mileage' => 8200,
            'mot_due' => now()->addMonths(10), 'insurance_due' => now()->addMonths(7), 'tax_due' => now()->addDays(10)]);
        FleetVehicle::create(['registration' => 'EY23VAN', 'make_model' => 'Volkswagen Polo', 'gearbox' => 'manual', 'seats' => 5, 'fuel_type' => 'petrol', 'mileage' => 21400,
            'mot_due' => now()->addMonths(5), 'insurance_due' => now()->addMonths(7), 'tax_due' => now()->addMonths(9)]);

        Storage::disk(DriverCheck::disk())->put("licences/{$customer->id}/demo-licence.jpg", '');
        $customer->driverChecks()->create(['full_name' => $customer->name, 'date_of_birth' => now()->subYears(34), 'licence_number' => 'CUSTO904019DC9AB', 'check_code' => 'Ab12Cd34',
            'points_declared' => 0, 'licence_photo_path' => "licences/{$customer->id}/demo-licence.jpg", 'status' => DriverCheckStatus::Approved, 'approved_until' => now()->addYear()]);

        // Paid without Stripe, so the job-day screens have something to work on locally. Kept off today and clear of
        // 10:00, so a booking made during a walkthrough can be moved onto Bay A right now with demo:start-soon.
        $this->paidBooking($bright, $bay, $valet, $car, now()->toImmutable()->nextWeekday()->setTime(14, 0), BookingStatus::Confirmed);

        $past = $this->paidBooking($bright, $bay, $valet, $car, now()->toImmutable()->subDays(5)->setTime(10, 0), BookingStatus::PaidOut);
        $past->payout()->create(['detailer_business_id' => $bright->id, 'stripe_transfer_id' => 'tr_demo_'.$past->id, 'amount_pence' => $past->detailer_share_pence]);
        Review::create(['booking_id' => $past->id, 'detailer_business_id' => $bright->id, 'customer_id' => $customer->id, 'rating' => 5, 'comment' => 'Car looks new. Turned up on time and kept me posted.']);
    }

    private function paidBooking(DetailerBusiness $business, $station, $service, $car, CarbonImmutable $start, BookingStatus $status): Booking
    {
        $price = $service->prices()->where('size_class', $car->size_class)->first();
        $end = $start->addMinutes($price->duration_min);
        $fee = (int) round($price->price_pence * config('payments.fee_percent') / 100);

        $booking = $business->bookings()->create([
            'customer_id' => $car->user_id, 'station_id' => $station->id, 'service_id' => $service->id, 'customer_vehicle_id' => $car->id,
            'vehicle_registration' => $car->registration, 'vehicle_description' => $car->description(), 'size_class' => $car->size_class,
            'mode' => ServiceMode::Unit, 'status' => $status, 'starts_at' => $start, 'ends_at' => $end, 'blocked_until' => $end->addMinutes($station->travel_buffer_min),
            'duration_min' => $price->duration_min, 'total_pence' => $price->price_pence, 'fee_pence' => $fee, 'detailer_share_pence' => $price->price_pence - $fee,
            'confirmed_at' => $start->subDays(2), 'completed_at' => $status === BookingStatus::PaidOut ? $end : null,
        ]);
        $booking->items()->create(['kind' => 'service', 'name' => $service->name, 'price_pence' => $price->price_pence, 'duration_min' => $price->duration_min]);
        $booking->events()->create(['to_status' => $status]);
        $booking->payment()->create([
            'stripe_payment_intent_id' => 'pi_demo_'.$booking->id, 'stripe_charge_id' => 'ch_demo_'.$booking->id,
            'amount_pence' => $price->price_pence, 'status' => PaymentStatus::Succeeded, 'paid_at' => $start->subDays(2),
        ]);

        return $booking;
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
