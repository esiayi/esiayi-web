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
];
