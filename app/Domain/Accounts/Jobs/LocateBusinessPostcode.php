<?php

namespace App\Domain\Accounts\Jobs;

use App\Domain\Accounts\Models\DetailerBusiness;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Http;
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
        $postcode = $this->business->base_postcode;

        $response = Http::timeout(5)
            ->acceptJson()
            ->get('https://api.postcodes.io/postcodes/'.rawurlencode($postcode));

        if ($response->notFound()) {
            Log::warning('Postcode not found', ['business' => $this->business->id, 'postcode' => $postcode]);
            $this->business->forceFill(['latitude' => null, 'longitude' => null])->saveQuietly();

            return;
        }

        $response->throw();

        $this->business->forceFill([
            'latitude' => $response->json('result.latitude'),
            'longitude' => $response->json('result.longitude'),
        ])->saveQuietly();
    }
}
