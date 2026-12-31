<?php

return [

    /*
    | Where texts go: "log" writes them to the log (local and staging), "twilio" sends them,
    | "none" drops them. Texts are only for the booking itself, never marketing.
    */
    'driver' => env('SMS_DRIVER', 'log'),

    // An alphanumeric sender (up to 11 characters) works for UK numbers without a phone number to rent.
    'from' => env('SMS_FROM', 'ESIAYI'),

    'twilio' => [
        'account_sid' => env('TWILIO_ACCOUNT_SID'),
        'auth_token' => env('TWILIO_AUTH_TOKEN'),
        // Optional: send through a Messaging Service instead of the sender above.
        'messaging_service_sid' => env('TWILIO_MESSAGING_SERVICE_SID'),
    ],

];
