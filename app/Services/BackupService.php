<?php

namespace App\Services;

use App\Contracts\DatabaseDumper;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

class BackupService
{
    public function __construct(private DatabaseDumper $dumper) {}

    public function create(): string
    {
        $dir = config('operations.backup_path');
        if (! is_dir($dir) && ! mkdir($dir, 0700, true)) {
            throw new \RuntimeException('Cannot create backup directory');
        }
        $dir = realpath($dir);
        $this->outsidePublic($dir);
        foreach (['learning', 'forms', 'local', 'public'] as $disk) {
            $source = Storage::disk($disk)->path('');
            $source = str_replace('\\', '/', realpath($source) ?: $source);
            $candidate = str_replace('\\', '/', $dir).'/';
            if (str_starts_with(strtolower($candidate), strtolower(rtrim($source, '/').'/'))) {
                throw new \RuntimeException('Backup directory must be outside all included storage disks');
            }
        }
        chmod($dir, 0700);
        $id = now()->format('Ymd-His').'-'.Str::uuid();
        $dump = $dir.'/'.$id.'.sql';
        $file = $dir.'/'.$id.'.zip';
        $zip = new ZipArchive;
        try {
            $this->dumper->dump($dump);
            if ($zip->open($file, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('Cannot open backup archive');
            }
            $entries = [];
            $add = function ($source, $name) use ($zip, &$entries) {
                if (! $zip->addFile($source, $name)) {
                    throw new \RuntimeException('Cannot add backup entry');
                }
                $entries[$name] = hash_file('sha256', $source);
            };
            $add($dump, 'database.sql');
            foreach (['learning', 'forms', 'local', 'public'] as $disk) {
                $base = Storage::disk($disk)->path('');
                if (! is_dir($base)) {
                    continue;
                }
                $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($base, \FilesystemIterator::SKIP_DOTS));
                foreach ($files as $entry) {
                    if ($entry->isLink() || ! $entry->isFile()) {
                        continue;
                    }
                    $name = str_replace('\\', '/', substr($entry->getPathname(), strlen(rtrim($base, '/\\')) + 1));
                    $add($entry->getPathname(), 'storage/'.$disk.'/'.$name);
                }
            }
            $zip->addFromString('manifest.json', json_encode(['format' => 1, 'created_at' => now()->toIso8601String(), 'sha256' => $entries], JSON_THROW_ON_ERROR));
            if (! $zip->close()) {
                throw new \RuntimeException('Cannot finish backup archive');
            }
            chmod($file, 0600);
            Cache::forever('operations.last_backup_at', now()->timestamp);

            return $file;
        } catch (\Throwable $e) {
            unset($zip);
            if (is_file($file)) {
                unlink($file);
            }
            throw $e;
        } finally {
            if (is_file($dump)) {
                unlink($dump);
            }
        }
    }

    /** Verify all entries, then restore into a NEW, empty directory. Never imports SQL automatically. */
    public function restore(string $archive, string $target): void
    {
        if (file_exists($target)) {
            throw new \RuntimeException('Restore target must not exist');
        }
        $parent = realpath(dirname($target));
        if (! $parent) {
            throw new \RuntimeException('Restore parent must exist');
        }
        $this->outsidePublic($parent);
        $zip = new ZipArchive;
        if ($zip->open($archive) !== true) {
            throw new \RuntimeException('Cannot open backup archive');
        }
        try {
            $manifest = json_decode($zip->getFromName('manifest.json') ?: '', true, flags: JSON_THROW_ON_ERROR);
            if (($manifest['format'] ?? null) !== 1 || ! isset($manifest['sha256']['database.sql']) || $zip->numFiles !== count($manifest['sha256']) + 1) {
                throw new \RuntimeException('Invalid backup manifest');
            }
            foreach ($manifest['sha256'] as $name => $hash) {
                if (! $this->safeName($name)) {
                    throw new \RuntimeException('Unsafe backup path');
                }
                $stream = $zip->getStream($name);
                if (! $stream) {
                    throw new \RuntimeException('Missing backup entry');
                }
                $context = hash_init('sha256');
                hash_update_stream($context, $stream);
                fclose($stream);
                if (! hash_equals($hash, hash_final($context))) {
                    throw new \RuntimeException('Backup checksum mismatch');
                }
            }
            mkdir($target, 0700);
            foreach (array_keys($manifest['sha256']) as $name) {
                $destination = $target.'/'.$name;
                if (! is_dir(dirname($destination))) {
                    mkdir(dirname($destination), 0700, true);
                }
                $in = $zip->getStream($name);
                $out = fopen($destination, 'xb');
                stream_copy_to_stream($in, $out);
                fclose($in);
                fclose($out);
                chmod($destination, 0600);
            }
        } finally {
            $zip->close();
        }
    }

    private function safeName(string $name): bool
    {
        return ! str_contains($name, '..') && ! str_contains($name, ':') && ! str_contains($name, '\\')
            && ($name === 'database.sql' || preg_match('~^storage/(learning|forms|local|public)/[^/].+$~', $name));
    }

    private function outsidePublic(string $dir): void
    {
        $dir = str_replace('\\', '/', $dir).'/';
        $public = str_replace('\\', '/', realpath(public_path())).'/';
        if (str_starts_with(strtolower($dir), strtolower($public))) {
            throw new \RuntimeException('Backups and restores must be outside the public web root');
        }
    }
}
