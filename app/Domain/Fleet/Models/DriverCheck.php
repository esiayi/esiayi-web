<?php

namespace App\Domain\Fleet\Models;

use App\Domain\Fleet\Enums\DriverCheckStatus;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['full_name', 'date_of_birth', 'licence_number', 'check_code', 'points_declared', 'licence_photo_path', 'status', 'approved_until', 'rejection_reason', 'reviewed_by', 'reviewed_at'])]
#[Hidden(['licence_number', 'check_code'])]
class DriverCheck extends Model
{
    protected function casts(): array
    {
        return [
            'status' => DriverCheckStatus::class,
            'date_of_birth' => 'immutable_date',
            'licence_number' => 'encrypted',
            'points_declared' => 'integer',
            'approved_until' => 'immutable_date',
            'reviewed_at' => 'immutable_datetime',
        ];
    }

    public static function disk(): string
    {
        return config('filesystems.documents_disk');
    }

    public function isValidOn(CarbonInterface $date): bool
    {
        return $this->status === DriverCheckStatus::Approved && $this->approved_until?->greaterThanOrEqualTo($date->startOfDay());
    }

    public function ageOn(CarbonInterface $date): int
    {
        return (int) $this->date_of_birth->diffInYears($date);
    }

    public function photoUrl(): string
    {
        return Storage::disk(self::disk())->temporaryUrl($this->licence_photo_path, now()->addMinutes(10));
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
