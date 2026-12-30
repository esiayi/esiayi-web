<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(StaffUserSeeder::class);

        if (app()->isLocal()) {
            $this->call(LocalDemoSeeder::class);
        }
    }
}
