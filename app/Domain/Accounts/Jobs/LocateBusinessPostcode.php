<?php

namespace App\Domain\Accounts\Jobs;

use App\Domain\Accounts\Models\DetailerBusiness;
use App\Support\Postcodes;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;

/** Turns the business's base postcode into coordinates, used to find detailers near a customer. */
class LocateBusinessPostcode implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [10, 60];

    public function __construct(public DetailerBusiness $business) {}

    public function handle(): void
    {
        $location = Postcodes::locate($this->business->base_postcode);

        if ($location === null) {
            Log::warning('Postcode not found', ['business' => $this->business->id, 'postcode' => $this->business->base_postcode]);
        }

        $this->business->forceFill([
            'latitude' => $location['latitude'] ?? null,
            'longitude' => $location['longitude'] ?? null,
        ])->saveQuietly();
    }
}
