<?php

return [
    // How long an unpaid booking keeps its slot.
    'hold_minutes' => 15,

    // Start times are offered on this grid, in minutes.
    'slot_step_minutes' => 15,

    // The earliest a job can start, counted from now.
    'min_notice_minutes' => 120,

    'max_days_ahead' => 60,

    // A customer can't hold more slots than this at once.
    'max_active_holds' => 2,

    // How far customers will drive to a unit, for search.
    'unit_search_radius_miles' => 10,

    // The owners set the real numbers. Detailers keep their share of whatever isn't refunded.
    'cancellation' => [
        'full_refund_until_hours_before' => 24,
        'late_refund_percent' => 50,
    ],

    // After a finished job, customers who haven't booked again get one "time for another" email this many days later.
    'rebook_reminder_days' => (int) env('REBOOK_REMINDER_DAYS', 70),

    // How long after a job the customer can report a problem. Payouts wait for this.
    'problem_window_hours' => 48,

    // Postcode areas customers can book in, like SW,SE,W. Empty means everywhere.
    'launch_areas' => array_filter(explode(',', strtoupper((string) env('LAUNCH_AREAS', '')))),
];
