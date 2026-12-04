<?php
return [
    'opening_date' => env('ACADEMY_OPENING_DATE', '2026-12-26T00:00:00+00:00'),
    'mail_ready' => (bool) env('ACADEMY_MAIL_READY', false),
    'agents' => ['dai'=>'Orion','mkt'=>'Mira','dsn'=>'Lyra','web'=>'Atlas'],
    'founder_cap' => 100,
    'juniors_ready' => (bool) env('ACADEMY_JUNIORS_READY', false),
    'company_number' => env('ACADEMY_COMPANY_NUMBER'),
    'contact_email' => env('ACADEMY_CONTACT_EMAIL'),
    'registered_address' => env('ACADEMY_REGISTERED_ADDRESS'),
];
