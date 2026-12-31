<?php

return [
    // While true, every legal page says it's a draft and highlights what still has to be decided.
    // Turn off only once a solicitor has reviewed the pages and the placeholders below are filled in.
    'draft' => (bool) env('LEGAL_DRAFT', true),

    'company_name' => env('LEGAL_COMPANY_NAME') ?: '[Company legal name]',
    'company_number' => env('LEGAL_COMPANY_NUMBER') ?: '[company number]',
    'registered_office' => env('LEGAL_REGISTERED_OFFICE') ?: '[registered office address]',
    'ico_number' => env('LEGAL_ICO_NUMBER') ?: '[ICO registration number]',
    'contact_email' => env('LEGAL_CONTACT_EMAIL') ?: (env('MAIL_FROM_ADDRESS') ?: '[contact email]'),
    'effective_date' => env('LEGAL_EFFECTIVE_DATE') ?: '[date these terms take effect]',

    // The most ESIAYI refunds under its guarantee when a job wasn't done properly and can't be put right.
    'guarantee_cap' => env('LEGAL_GUARANTEE_CAP') ?: '[amount]',
];
