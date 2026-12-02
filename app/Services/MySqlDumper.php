<?php

namespace App\Services;

use App\Contracts\DatabaseDumper;
use Symfony\Component\Process\Process;

class MySqlDumper implements DatabaseDumper
{
    public function dump(string $destination): void
    {
        if (config('database.default') !== 'mysql') {
            throw new \RuntimeException('Backups require a MySQL connection');
        }
        $db = config('database.connections.mysql');
        if (! preg_match('/^[a-zA-Z0-9_]+$/', $db['database']) || ! empty($db['url'])) {
            throw new \RuntimeException('Configure explicit MySQL backup connection fields');
        }
        $options = tempnam(storage_path('framework'), 'backup-client-');
        chmod($options, 0600);
        $quote = fn ($s) => '"'.str_replace(['\\', '"', "\r", "\n"], ['\\\\', '\\"', '\\r', '\\n'], (string) $s).'"';
        file_put_contents($options, "[client]\nuser=".$quote($db['username'])."\npassword=".$quote($db['password'])."\nhost=".$quote($db['host'])."\nport=".(int) $db['port']."\n");
        try {
            $process = new Process([config('operations.mysqldump_binary'), '--defaults-extra-file='.$options,
                '--single-transaction', '--quick', '--routines', '--events', '--triggers', '--no-tablespaces',
                '--result-file='.$destination, $db['database']], timeout: 600);
            $process->run();
            if (! $process->isSuccessful() || ! filesize($destination)) {
                throw new \RuntimeException('Database backup failed; check local database/client permissions');
            }
        } finally {
            unlink($options);
        }
    }
}
