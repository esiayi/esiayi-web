<?php

return [
    // Courtesy cars need hire insurance, so they stay off outside local development until FLEET_ENABLED is set.
    'enabled' => (bool) env('FLEET_ENABLED', env('APP_ENV') === 'local'),

    // Placeholders until the owners and the insurer set them.
    'price_pence' => (int) env('FLEET_PRICE_PENCE', 2500),
    'deposit_pence' => (int) env('FLEET_DEPOSIT_PENCE', 25000),

    // The car is ready before the job starts and returned after it ends, then cleaned.
    'pickup_before_minutes' => 30,
    'return_after_minutes' => 30,
    'cleaning_minutes' => 30,

    // Card holds lapse after about seven days; older holds are replaced by charging the saved card.
    'deposit_hold_days' => 6,

    'driver_rules' => [
        'min_age' => 25,
        'max_points' => 6,
    ],
    'driver_check_valid_months' => 12,

    // Warn staff this many days before an MOT, insurance or tax date.
    'compliance_warn_days' => 14,
];
