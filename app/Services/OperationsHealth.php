<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class OperationsHealth
{
    public function problems(): array
    {
        $problems = [];
        try {
            DB::select('SELECT 1');
            $heartbeat = Cache::get('operations.scheduler_heartbeat');
            if (! $heartbeat || $heartbeat < now()->subMinutes(config('operations.heartbeat_max_minutes'))->timestamp) {
                $problems[] = 'scheduler_stale';
            }
            if (DB::table('failed_jobs')->exists()) {
                $problems[] = 'failed_jobs';
            }
            if (DB::table('jobs')->where('available_at', '<', now()->subMinutes(config('operations.queue_max_minutes'))->timestamp)->exists()) {
                $problems[] = 'queue_stale';
            }
            if (config('operations.backups_enabled')) {
                $last = Cache::get('operations.last_backup_at');
                if (! $last || $last < now()->subHours(config('operations.backup_max_hours'))->timestamp) {
                    $problems[] = 'backup_stale';
                }
            }
        } catch (\Throwable) {
            $problems[] = 'database_or_cache';
        }

        return $problems;
    }
}
