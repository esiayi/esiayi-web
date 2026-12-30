<?php

return [
    // ESIAYI's cut of each booking, in percent. The owners haven't set it yet; 15 is the design's example.
    'fee_percent' => (float) env('ESIAYI_FEE_PERCENT', 15),

    'currency' => 'gbp',

    // How long after a job is completed before the detailer is paid, so the customer can report a problem.
    'payout_delay_hours' => 48,
];
