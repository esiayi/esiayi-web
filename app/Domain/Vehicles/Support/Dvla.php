<?php

namespace App\Domain\Vehicles\Support;

use App\Domain\Vehicles\Models\Vehicle;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** DVLA's Vehicle Enquiry Service: make, colour and year from a registration. */
final class Dvla
{
    public static function isConfigured(): bool
    {
        return filled(config('services.dvla.key'));
    }

    /**
     * Null when DVLA isn't set up, doesn't know the registration, or is unavailable. The customer types the details instead.
     *
     * @return array{make: ?string, colour: ?string, year: ?int}|null
     */
    public static function lookup(string $registration): ?array
    {
        if (! self::isConfigured()) {
            return null;
        }

        try {
            $response = Http::timeout(5)
                ->withHeaders(['x-api-key' => config('services.dvla.key')])
                ->acceptJson()
                ->post(config('services.dvla.url'), ['registrationNumber' => Vehicle::normaliseRegistration($registration)]);

            if ($response->notFound() || $response->badRequest()) {
                return null;
            }

            $response->throw();
        } catch (ConnectionException|RequestException $e) {
            Log::warning('DVLA lookup failed', ['error' => $e->getMessage()]);

            return null;
        }

        return [
            'make' => $response->json('make'),
            'colour' => $response->json('colour'),
            'year' => $response->json('yearOfManufacture'),
        ];
    }
}
