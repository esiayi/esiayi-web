<?php

namespace App\Domain\Vehicles\Models;

use App\Domain\Catalogue\Enums\SizeClass;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['registration', 'make', 'colour', 'year', 'size_class', 'size_unsure'])]
class Vehicle extends Model
{
    protected $table = 'customer_vehicles';

    protected function casts(): array
    {
        return [
            'size_class' => SizeClass::class,
            'size_unsure' => 'boolean',
            'year' => 'integer',
        ];
    }

    /** "ab12 cde" becomes "AB12CDE", the form DVLA and the unique index use. */
    public static function normaliseRegistration(string $registration): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $registration));
    }

    /** @return BelongsTo<User, $this> */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** "Silver Ford, 2019". */
    public function sizeLabel(): string
    {
        return $this->size_class->label().($this->size_unsure ? ' (not sure)' : '');
    }

    public function description(): ?string
    {
        $text = trim(collect([ucfirst(strtolower((string) $this->colour)), $this->make ? ucwords(strtolower($this->make)) : null])->filter()->join(' '));

        return collect([$text ?: null, $this->year])->filter()->join(', ') ?: null;
    }
}
