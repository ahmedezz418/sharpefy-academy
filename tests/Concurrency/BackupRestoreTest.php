<?php

namespace Tests\Concurrency;

use App\Services\BackupService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class BackupRestoreTest extends TestCase
{
    public function test_a_real_database_dump_and_upload_restore_into_an_isolated_database(): void
    {
        require_once __DIR__.'/safety.php';
        concurrencySafety();
        $dir = storage_path('framework/testing/restore-'.Str::uuid());
        mkdir($dir, 0700, true);
        $targetDatabase = 'afiidah_007_restore_test';
        config(['operations.backup_path' => $dir.'/archives', 'operations.mysqldump_binary' => PHP_OS_FAMILY === 'Windows' ? 'C:/xampp/mysql/bin/mysqldump.exe' : 'mysqldump']);
        foreach (['learning', 'forms', 'local', 'public'] as $disk) {
            config(['filesystems.disks.'.$disk => ['driver' => 'local', 'root' => $dir.'/disks/'.$disk, 'throw' => true]]);
            Storage::forgetDisk($disk);
        }
        Storage::disk('learning')->put('test/audio.wav', 'RESTORED-UPLOAD');
        DB::statement('DROP TABLE IF EXISTS backup_probe');
        DB::statement('CREATE TABLE backup_probe (id INT PRIMARY KEY, marker VARCHAR(100)) ENGINE=InnoDB');
        $marker = (string) Str::uuid();
        DB::table('backup_probe')->insert(['id' => 1, 'marker' => $marker]);
        try {
            $archive = app(BackupService::class)->create();
            app(BackupService::class)->restore($archive, $dir.'/restored');
            DB::statement('DROP DATABASE IF EXISTS '.$targetDatabase);
            DB::statement('CREATE DATABASE '.$targetDatabase.' CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
            $db = config('database.connections.mysql');
            $process = new Process([PHP_OS_FAMILY === 'Windows' ? 'C:/xampp/mysql/bin/mysql.exe' : 'mysql',
                '--host=127.0.0.1', '--port='.$db['port'], '--user='.$db['username'], '--database='.$targetDatabase],
                base_path(), ['MYSQL_PWD' => $db['password']], fopen($dir.'/restored/database.sql', 'rb'), 60);
            $process->mustRun();
            config(['database.connections.restore_test' => array_merge($db, ['database' => $targetDatabase])]);
            $this->assertSame($marker, DB::connection('restore_test')->table('backup_probe')->value('marker'));
            $this->assertSame('RESTORED-UPLOAD', file_get_contents($dir.'/restored/storage/learning/test/audio.wav'));
        } finally {
            DB::disconnect('restore_test');
            DB::statement('DROP DATABASE IF EXISTS '.$targetDatabase);
            DB::statement('DROP TABLE IF EXISTS backup_probe');
            if (str_starts_with($dir, storage_path('framework/testing/restore-'))) {
                File::deleteDirectory($dir);
            }
        }
    }
}
