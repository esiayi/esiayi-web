<?php

namespace App\Domain\Search;

use App\Support\Postcodes;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;

/** Which postcode districts have enough real supply to deserve a public area page. */
final class AreaPages
{
    public const CACHE_KEY = 'seo:live-districts';

    public function __construct(private FindDetailers $find) {}

    /** @return array<string, array{borough: ?string, detailers: int}> district => details, for the published pages */
    public function live(): array
    {
        return Cache::get(self::CACHE_KEY, []);
    }

    /** Re-checks every configured district against current supply. Run daily on the queue. */
    public function refresh(): array
    {
        $live = [];

        foreach (config('seo.districts') as $district) {
            try {
                $where = Postcodes::locateDistrict($district);
            } catch (ConnectionException|RequestException) {
                $where = null;
            }

            if ($where === null) {
                continue;
            }

            $count = ($this->find)($where['latitude'], $where['longitude'], perPage: 1)->total();

            if ($count >= config('seo.min_detailers')) {
                $live[$district] = ['borough' => $where['borough'], 'detailers' => $count];
            }
        }

        Cache::forever(self::CACHE_KEY, $live);

        return $live;
    }
}
