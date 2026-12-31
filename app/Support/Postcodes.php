<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** UK postcodes: format checks, and coordinates from postcodes.io. */
final class Postcodes
{
    public const PATTERN = '/^[A-Z]{1,2}[0-9][A-Z0-9]? ?[0-9][A-Z]{2}$/i';

    private const EARTH_RADIUS_MILES = 3958.8;

    public static function isValid(string $postcode): bool
    {
        return (bool) preg_match(self::PATTERN, trim($postcode));
    }

    /** "SW1A 2AA" is in area "SW". */
    public static function area(string $postcode): string
    {
        preg_match('/^[A-Z]+/', strtoupper(trim($postcode)), $m);

        return $m[0] ?? '';
    }

    /** Whether ESIAYI takes bookings there yet. No launch areas set means everywhere. */
    public static function inLaunchArea(string $postcode): bool
    {
        $areas = config('bookings.launch_areas');

        return $areas === [] || in_array(self::area($postcode), $areas, true);
    }

    /** "n19gu" or "N1 9GU " becomes "N1 9GU". */
    public static function normalise(string $postcode): string
    {
        $compact = strtoupper(preg_replace('/\s+/', '', $postcode));

        return substr($compact, 0, -3).' '.substr($compact, -3);
    }

    /**
     * Null when postcodes.io doesn't know the postcode. Throws when the service is down.
     *
     * @return array{latitude: float, longitude: float}|null
     */
    /**
     * The middle of a postcode district such as SW4, and the borough it's mostly in. Null when it doesn't exist.
     *
     * @return array{latitude: float, longitude: float, borough: ?string}|null
     */
    public static function locateDistrict(string $district): ?array
    {
        $district = strtoupper(trim($district));

        return Cache::remember('postcode-district:'.$district, now()->addDays(90), function () use ($district) {
            $response = Http::timeout(5)->acceptJson()->get('https://api.postcodes.io/outcodes/'.rawurlencode($district));

            if ($response->notFound()) {
                return null;
            }

            $response->throw();

            return [
                'latitude' => (float) $response->json('result.latitude'),
                'longitude' => (float) $response->json('result.longitude'),
                'borough' => $response->json('result.admin_district.0'),
            ];
        });
    }

    public static function locate(string $postcode): ?array
    {
        $postcode = self::normalise($postcode);

        return Cache::remember('postcode:'.$postcode, now()->addDays(30), function () use ($postcode) {
            $response = Http::timeout(5)
                ->acceptJson()
                ->get('https://api.postcodes.io/postcodes/'.rawurlencode($postcode));

            if ($response->notFound()) {
                return null;
            }

            $response->throw();

            return [
                'latitude' => (float) $response->json('result.latitude'),
                'longitude' => (float) $response->json('result.longitude'),
            ];
        });
    }

    public static function milesBetween(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $dLat = deg2rad($lat2 - $lat1);
        $dLng = deg2rad($lng2 - $lng1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLng / 2) ** 2;

        return self::EARTH_RADIUS_MILES * 2 * asin(min(1, sqrt($a)));
    }

    /** SQL for the distance in miles from a point to a row's latitude and longitude columns. Bind lat, lat, lng in that order. */
    public static function milesSql(string $latColumn = 'latitude', string $lngColumn = 'longitude'): string
    {
        return self::EARTH_RADIUS_MILES." * 2 * asin(least(1, sqrt(power(sin(radians({$latColumn} - ?) / 2), 2) + cos(radians(?)) * cos(radians({$latColumn})) * power(sin(radians({$lngColumn} - ?) / 2), 2))))";
    }
}
