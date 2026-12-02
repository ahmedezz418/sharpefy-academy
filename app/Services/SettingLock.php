<?php

namespace App\Services;

use App\Models\Setting;

class SettingLock
{
    public static function lock(): void
    {
        // Shared durable mutex for bounded editorial lists and first page revisions.
        \Illuminate\Support\Facades\DB::table('settings')->insertOrIgnore(['key' => '_editor_lock', 'value' => 'null', 'created_at' => now(), 'updated_at' => now()]);
        Setting::where('key', '_editor_lock')->lockForUpdate()->firstOrFail();
    }
}
