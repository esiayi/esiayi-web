<?php

namespace Database\Seeders;

use App\Domain\Catalogue\Models\ServiceCategory;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

// The service types detailers choose from. Adds missing ones only, so staff edits are kept.
class ServiceCategorySeeder extends Seeder
{
    public function run(): void
    {
        $names = [
            'Exterior wash', 'Full valet', 'Interior deep clean', 'Machine polish', 'Paint correction',
            'Ceramic coating', 'Headlight restoration', 'Engine bay clean', 'Other',
        ];

        foreach ($names as $i => $name) {
            ServiceCategory::firstOrCreate(['slug' => Str::slug($name)], ['name' => $name, 'sort' => ($i + 1) * 10]);
        }
    }
}
