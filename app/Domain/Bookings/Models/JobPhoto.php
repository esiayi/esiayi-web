<?php

namespace App\Domain\Bookings\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** Before and after photos, kept private and shown through short-lived links. */
#[Fillable(['stage', 'path', 'uploaded_by'])]
class JobPhoto extends Model
{
    public const UPDATED_AT = null;

    public static function disk(): string
    {
        return config('filesystems.photos_disk');
    }

    public function url(): string
    {
        return Storage::disk(self::disk())->temporaryUrl($this->path, now()->addMinutes(30));
    }

    /** @return BelongsTo<Booking, $this> */
    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class);
    }
}
