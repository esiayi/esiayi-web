<?php

namespace Database\Seeders;

use App\Domain\Accounts\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

// Creates the first ESIAYI staff account from ADMIN_EMAIL and ADMIN_PASSWORD. Does nothing if it exists.
class StaffUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        if (! $email || User::where('email', $email)->exists()) {
            return;
        }

        $password = env('ADMIN_PASSWORD') ?: Str::password(20);

        User::create([
            'name' => 'ESIAYI admin',
            'email' => $email,
            'password' => $password,
            'role' => UserRole::Staff,
        ])->markEmailAsVerified();

        if (! env('ADMIN_PASSWORD')) {
            $this->command?->warn("Staff account {$email} created with password: {$password}");
            $this->command?->warn('It is shown once. Change it after signing in.');
        }
    }
}
