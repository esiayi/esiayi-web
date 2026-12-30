<?php

namespace Database\Seeders;

use App\Domain\Accounts\Models\DetailerBusiness;
use App\Models\User;
use Illuminate\Database\Seeder;

// Local development only: one detailer with an approved business, and one customer. Password: password
class LocalDemoSeeder extends Seeder
{
    public function run(): void
    {
        $detailer = User::firstWhere('email', 'detailer@esiayi.local')
            ?? User::factory()->detailer()->create(['name' => 'Demo Detailer', 'email' => 'detailer@esiayi.local']);

        if ($detailer->businesses()->doesntExist()) {
            DetailerBusiness::factory()->approved()->ownedBy($detailer)->create([
                'name' => 'Bright Detailing',
                'slug' => 'bright-detailing',
            ]);
        }

        User::firstWhere('email', 'customer@esiayi.local')
            ?? User::factory()->create(['name' => 'Demo Customer', 'email' => 'customer@esiayi.local']);
    }
}
