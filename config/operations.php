<?php

return [
    'backups_enabled' => env('OPS_BACKUPS_ENABLED', false),
    'backup_path' => env('OPS_BACKUP_PATH', storage_path('backups')),
    'mysqldump_binary' => env('OPS_MYSQLDUMP_BINARY', 'mysqldump'),
    'queue_max_minutes' => (int) env('OPS_QUEUE_MAX_MINUTES', 10),
    'backup_max_hours' => (int) env('OPS_BACKUP_MAX_HOURS', 26),
    'heartbeat_max_minutes' => (int) env('OPS_HEARTBEAT_MAX_MINUTES', 5),
];
