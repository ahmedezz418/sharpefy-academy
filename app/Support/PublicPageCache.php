<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class PublicPageCache
{
    public static function invalidate(): void
    {
        Cache::forever('public-site:revision', (string) Str::uuid());
        // Rotate again after commit: an in-flight renderer must not leave pre-commit data cached.
        if (DB::transactionLevel() > 0) {
            DB::afterCommit(fn () => Cache::forever('public-site:revision', (string) Str::uuid()));
        }
    }

    public static function key(string $path): string
    {
        $revision = Cache::rememberForever('public-site:revision', fn () => (string) Str::uuid());
        // Local source/deploy changes also invalidate without relying on model events.
        $files = array_merge(glob(resource_path('views/public/*.blade.php')), glob(resource_path('views/public/partials/*.blade.php')), glob(resource_path('views/layouts/public.blade.php')), glob(lang_path('*/public.php')), glob(lang_path('*/membership.php')), [resource_path('views/partials/theme-head.blade.php'), resource_path('js/theme/bootstrap.js'), resource_path('css/theme-first-paint.css'), resource_path('css/public.css'), resource_path('css/public-polish.css'), resource_path('css/door-of-light.css'), public_path('door-of-light.js'), public_path('public-site.js'), public_path('public-sliders.js'), base_path('config/public-site.php'), base_path('config/memberships.php'), resource_path('css/memberships.css'), resource_path('css/public-discovery.css')]);
        $digest = hash_init('sha256');
        foreach ($files as $file) {
            hash_update_file($digest, $file);
        }
        if (is_file(public_path('build/manifest.json'))) {
            hash_update_file($digest, public_path('build/manifest.json'));
        }

        return 'public-site:'.hash('sha256', implode('|', [$revision, config('public-site.cache_version'), app()->environment(), config('app.url'), (int) config('public-site.copy_approved'), now()->year, hash_final($digest), $path]));
    }
}
