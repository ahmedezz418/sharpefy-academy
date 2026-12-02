<?php
// Local development only: prints the current two-factor code for a demo staff account.
//   WHO=super php artisan tinker --execute="require base_path('scripts/dev/otp.php');"     (or WHO=teacher)
abort_unless(app()->isLocal(), 403);
$who = getenv('WHO') ?: 'super';
$secret = trim(file_get_contents(storage_path("app/dev-2fa/{$who}.txt")));
echo app(PragmaRX\Google2FA\Google2FA::class)->getCurrentOtp($secret);
