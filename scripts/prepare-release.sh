#!/usr/bin/env bash
# Owner-authorized, already-uploaded STAGING release only. Never uploads or changes a domain.
set -euo pipefail
[ "$1" = staging ] || { echo 'Usage: PHP_BIN=/confirmed/php82 scripts/prepare-release.sh staging'; exit 1; }
cd "$(dirname "$0")/.."
[ -f .env ] && [ -d vendor ] && [ -f public/build/manifest.json ] || { echo 'Missing shared .env, vendor or built manifest'; exit 1; }
[ ! -e public/.env ] || { echo '.env must be outside public'; exit 1; }
"$PHP_BIN" -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php"; $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap(); if (PHP_VERSION_ID < 80200 || !$app->environment("staging") || config("app.debug")) {fwrite(STDERR, "Requires PHP >=8.2, APP_ENV=staging and APP_DEBUG=false\n"); exit(1);} foreach (["pdo_mysql", "openssl", "mbstring", "fileinfo", "zip"] as $e) {if (!extension_loaded($e)) {fwrite(STDERR, "Missing extension: ".$e."\n"); exit(1);}}'
"$PHP_BIN" artisan migrate --force
"$PHP_BIN" artisan optimize
"$PHP_BIN" artisan queue:restart
printf '%s\n' 'Staging release prepared. Switching document roots and go-live require the documented launch gates.'
