<?php

namespace App\Support;

final class Theme
{
    public static function bootstrapScript(): string
    {
        // Normalize bytes for a stable CSP hash on Windows and Linux alike.
        return str_replace("\r\n", "\n", file_get_contents(resource_path('js/theme/bootstrap.js')));
    }

    public static function scriptHash(): string
    {
        return 'sha256-'.base64_encode(hash('sha256', self::bootstrapScript(), true));
    }

    public static function assetVersion(): string
    {
        return substr(hash('sha256', hash_file('sha256', public_path('public-site.js')).hash_file('sha256', public_path('public-sliders.js'))), 0, 16);
    }
}
