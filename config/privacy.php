<?php

return [
    'policy_version' => env('PRIVACY_POLICY_VERSION', 'draft-007'),
    'policy_approved' => env('PRIVACY_POLICY_APPROVED', false),
    // Temporary export delivery window; not the owner's legal record-retention policy.
    'export_hours' => (int) env('PRIVACY_EXPORT_HOURS', 24),
];
