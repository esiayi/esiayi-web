<?php

// Postcode districts that may get an area page. A page only goes live, and into the sitemap, once at least one
// bookable detailer covers the district: Google treats pages made just to rank for a place as doorway spam.
$range = fn (string $area, int $from, int $to) => array_map(fn (int $n) => $area.$n, range($from, $to));

return [
    'districts' => array_values(array_unique([
        ...$range('E', 1, 18), 'E1W', 'E20',
        ...$range('N', 1, 22),
        ...$range('NW', 1, 11),
        ...$range('SE', 1, 28),
        'SW1A', 'SW1E', 'SW1H', 'SW1P', 'SW1V', 'SW1W', 'SW1X', 'SW1Y', ...$range('SW', 2, 20),
        ...$range('W', 2, 14),
        'EC1V', 'EC1M', 'EC2A',
    ])),

    // How many detailers must cover a district before its page is published.
    'min_detailers' => (int) env('SEO_MIN_DETAILERS', 1),
];
