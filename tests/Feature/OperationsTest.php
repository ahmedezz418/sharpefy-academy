<?php

namespace Tests\Feature;

use App\Contracts\DatabaseDumper;
use App\Services\BackupService;
use App\Services\OperationsHealth;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;
use ZipArchive;

class OperationsTest extends TestCase
{
    use RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->dir = storage_path('framework/testing/backup-'.Str::uuid());
        mkdir($this->dir, 0700, true);
        config(['operations.backup_path' => $this->dir.'/archives']);
        foreach (['learning', 'forms', 'local', 'public', 'privacy'] as $disk) {
            Storage::fake($disk);
        }
        $this->app->bind(DatabaseDumper::class, fn () => new class implements DatabaseDumper
        {
            public function dump(string $destination): void
            {
                file_put_contents($destination, '-- fake SQL fixture');
            }
        });
    }

    protected function tearDown(): void
    {
        // Only this test's verified random workspace directory is removed.
        if (str_starts_with($this->dir, storage_path('framework/testing/backup-'))) {
            File::deleteDirectory($this->dir);
        }
        parent::tearDown();
    }

    public function test_database_and_private_storage_restore_with_checksums_without_keys_or_temporary_exports(): void
    {
        Storage::disk('learning')->put('nested/audio.wav', 'LEARNING-FILE');
        Storage::disk('forms')->put('submission.pdf', 'FORM-FILE');
        Storage::disk('privacy')->put('exports/private.zip', 'TEMPORARY');
        $service = app(BackupService::class);
        $archive = $service->create();
        $service->restore($archive, $this->dir.'/restore');
        $this->assertSame('-- fake SQL fixture', file_get_contents($this->dir.'/restore/database.sql'));
        $this->assertSame('LEARNING-FILE', file_get_contents($this->dir.'/restore/storage/learning/nested/audio.wav'));
        $this->assertSame('FORM-FILE', file_get_contents($this->dir.'/restore/storage/forms/submission.pdf'));
        $this->assertFileDoesNotExist($this->dir.'/restore/.env');
        $this->assertDirectoryDoesNotExist($this->dir.'/restore/storage/privacy');
        $this->assertSame([], glob(dirname($archive).'/*.sql'));
        $this->assertNotNull(Cache::get('operations.last_backup_at'));
        $this->expectException(\RuntimeException::class);
        $service->restore($archive, $this->dir.'/restore');
    }

    public function test_backups_cannot_include_their_own_archive_directory(): void
    {
        config(['operations.backup_path' => Storage::disk('local')->path('backups')]);
        $this->expectException(\RuntimeException::class);
        app(BackupService::class)->create();
    }

    public function test_restore_rejects_modified_data_before_writing_any_file(): void
    {
        $service = app(BackupService::class);
        $archive = $service->create();
        $zip = new ZipArchive;
        $zip->open($archive);
        $zip->addFromString('database.sql', 'TAMPERED');
        $zip->close();
        try {
            $service->restore($archive, $this->dir.'/tampered');
            $this->fail('Tampered backup must be refused');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('checksum', $e->getMessage());
        }
        $this->assertDirectoryDoesNotExist($this->dir.'/tampered');
    }

    public function test_restore_rejects_traversal_and_backup_rejects_a_public_directory(): void
    {
        $zip = new ZipArchive;
        $archive = $this->dir.'/malicious.zip';
        $zip->open($archive, ZipArchive::CREATE);
        $zip->addFromString('../escape', 'bad');
        $zip->addFromString('database.sql', 'sql');
        $zip->addFromString('manifest.json', json_encode(['format' => 1, 'sha256' => ['../escape' => hash('sha256', 'bad'), 'database.sql' => hash('sha256', 'sql')]]));
        $zip->close();
        try {
            app(BackupService::class)->restore($archive, $this->dir.'/unsafe');
            $this->fail('Unsafe path must be refused');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('Unsafe', $e->getMessage());
        }
        config(['operations.backup_path' => public_path()]);
        $this->expectException(\RuntimeException::class);
        app(BackupService::class)->create();
    }

    public function test_health_probe_is_minimal_and_detects_cron_queue_and_backup_failures(): void
    {
        $this->get('/ops/health')->assertStatus(503)->assertExactJson(['status' => 'unavailable']);
        $this->artisan('afiidah:heartbeat')->assertSuccessful();
        $this->get('/ops/health')->assertOk()->assertExactJson(['status' => 'ok']);
        config(['operations.backups_enabled' => true]);
        $this->get('/ops/health')->assertStatus(503)->assertDontSee('backup_stale');
        Cache::forever('operations.last_backup_at', now()->timestamp);
        $this->artisan('afiidah:health')->assertSuccessful();
        DB::table('jobs')->insert(['queue' => 'default', 'payload' => '{}', 'attempts' => 0, 'available_at' => now()->subHour()->timestamp, 'created_at' => now()->subHour()->timestamp]);
        $this->get('/ops/health')->assertStatus(503)->assertDontSee('queue_stale');
        $this->artisan('afiidah:health')->assertFailed();
        $this->travel(6)->minutes();
        $this->assertContains('scheduler_stale', app(OperationsHealth::class)->problems());
    }
}
