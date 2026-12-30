<?php

namespace App\Domain\Accounts\Jobs;

use App\Domain\Accounts\Enums\DocumentType;
use App\Domain\Accounts\Models\BusinessDocument;
use App\Domain\Accounts\Notifications\DocumentExpiring;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;

/** Warns owners 30 days before their insurance runs out. When it does, the business drops out of search by itself. */
class WarnExpiringDocuments implements ShouldQueue
{
    use Queueable;

    public const WARN_DAYS = 30;

    public function handle(): void
    {
        BusinessDocument::query()
            ->with('business.owners')
            ->where('type', DocumentType::PublicLiabilityInsurance)
            ->whereNull('expiry_warned_at')
            ->whereBetween('expires_at', [today(), today()->addDays(self::WARN_DAYS)])
            ->each(function (BusinessDocument $document) {
                $newer = $document->business->documents()
                    ->where('type', DocumentType::PublicLiabilityInsurance)
                    ->where('expires_at', '>', $document->expires_at)
                    ->exists();

                $document->update(['expiry_warned_at' => now()]);

                if (! $newer) {
                    Notification::send($document->business->owners, new DocumentExpiring($document));
                }
            });
    }
}
