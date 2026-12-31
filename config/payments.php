<?php

return [
    // ESIAYI's cut of each booking, in percent. The owners haven't set it yet; 15 is the design's example.
    // This is the rate on a customer's first booking with a detailer that ESIAYI found for them.
    'fee_percent' => (float) env('ESIAYI_FEE_PERCENT', 15),

    // The rate when the customer has booked this detailer through ESIAYI in the last year. Lower than the first
    // booking keeps repeat jobs on ESIAYI rather than in cash; the same as fee_percent until the owners decide.
    'repeat_fee_percent' => (float) env('ESIAYI_REPEAT_FEE_PERCENT', env('ESIAYI_FEE_PERCENT', 15)),

    // The rate on customers the detailer brought in through their own booking link.
    'own_client_fee_percent' => (float) env('ESIAYI_OWN_CLIENT_FEE_PERCENT', env('ESIAYI_FEE_PERCENT', 15)),

    // A customer counts as new again after this long without booking the detailer.
    'repeat_window_days' => 365,

    'currency' => 'gbp',

    // How long after a job is completed before the detailer is paid, so the customer can report a problem.
    'payout_delay_hours' => 48,
];
