<?php

namespace App\Domain\Accounts\Models;

use App\Domain\Accounts\Enums\BusinessStatus;
use App\Domain\Accounts\Enums\MemberRole;
use App\Domain\Accounts\Enums\ServiceMode;
use App\Models\User;
use Database\Factories\Accounts\DetailerBusinessFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

#[Fillable(['name', 'slug', 'status', 'service_mode', 'base_postcode', 'approved_at'])]
class DetailerBusiness extends Model
{
    /** @use HasFactory<DetailerBusinessFactory> */
    use HasFactory;

    protected $attributes = [
        'status' => 'pending',
    ];

    protected function casts(): array
    {
        return [
            'status' => BusinessStatus::class,
            'service_mode' => ServiceMode::class,
            'approved_at' => 'datetime',
        ];
    }

    protected static function newFactory(): DetailerBusinessFactory
    {
        return DetailerBusinessFactory::new();
    }

    /** @return BelongsToMany<User, $this> */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'business_members')
            ->using(BusinessMember::class)
            ->withPivot('role')
            ->withTimestamps();
    }

    public function addMember(User $user, MemberRole $role): void
    {
        $this->members()->attach($user, ['role' => $role->value]);
    }

    public static function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'detailer';
        $slug = $base;

        for ($n = 2; static::where('slug', $slug)->exists(); $n++) {
            $slug = "{$base}-{$n}";
        }

        return $slug;
    }
}
