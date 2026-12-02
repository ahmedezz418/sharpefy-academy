<?php

return [
    // Set the canonical origin (APP_URL) before staging/production indexing.
    'copy_approved' => (bool) env('PUBLIC_SITE_COPY_APPROVED', false),
    'cache_seconds' => (int) env('PUBLIC_SITE_CACHE_SECONDS', 300),
    'cache_version' => env('PUBLIC_SITE_CACHE_VERSION', '1'),
];
