<?php

namespace Database\Factories\Accounts;

use App\Domain\Accounts\Enums\BusinessStatus;
use App\Domain\Accounts\Enums\MemberRole;
use App\Domain\Accounts\Enums\ServiceMode;
use App\Domain\Accounts\Models\DetailerBusiness;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<DetailerBusiness>
 */
class DetailerBusinessFactory extends Factory
{
    protected $model = DetailerBusiness::class;

    public function definition(): array
    {
        $name = fake()->unique()->company().' Detailing';

        return [
            'name' => $name,
            'slug' => Str::slug($name),
            'status' => BusinessStatus::Pending,
            'service_mode' => ServiceMode::Mobile,
            'base_postcode' => 'SW1A 1AA',
        ];
    }

    public function approved(): static
    {
        return $this->state(fn () => [
            'status' => BusinessStatus::Approved,
            'approved_at' => now(),
        ]);
    }

    public function ownedBy(User $owner): static
    {
        return $this->afterCreating(fn (DetailerBusiness $business) => $business->addMember($owner, MemberRole::Owner));
    }
}
