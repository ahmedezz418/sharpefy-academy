<?php

return [
    // Enable enforcement only after the documented staging CSP/device pass.
    'csp_enforce' => env('SECURITY_CSP_ENFORCE', false),
    'hsts' => env('SECURITY_HSTS', false),
];
