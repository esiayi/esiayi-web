<?php

namespace App\Domain\Accounts\Models;

use App\Domain\Accounts\Enums\DocumentType;
use App\Models\User;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable(['detailer_business_id', 'type', 'path', 'original_name', 'expires_at', 'uploaded_by', 'expiry_warned_at', 'covers_customer_vehicles'])]
class BusinessDocument extends Model
{
    protected static function booted(): void
    {
        static::deleted(fn (self $document) => Storage::disk(self::disk())->delete($document->path));
    }

    public function temporaryUrl(): string
    {
        return Storage::disk(self::disk())->temporaryUrl($this->path, now()->addMinutes(10));
    }

    protected function casts(): array
    {
        return [
            'covers_customer_vehicles' => 'boolean',
            'type' => DocumentType::class,
            'expires_at' => 'immutable_date',
        ];
    }

    /** @return BelongsTo<DetailerBusiness, $this> */
    public function business(): BelongsTo
    {
        return $this->belongsTo(DetailerBusiness::class, 'detailer_business_id');
    }

    /** @return BelongsTo<User, $this> */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function isCurrent(): bool
    {
        return $this->expires_at === null || $this->expires_at->isFuture() || $this->expires_at->isToday();
    }

    public static function disk(): string
    {
        return config('filesystems.documents_disk');
    }
}
