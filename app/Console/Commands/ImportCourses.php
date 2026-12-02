<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\CourseImporter;
use Illuminate\Console\Command;

class ImportCourses extends Command
{
    protected $signature = 'courses:import {file} {--as= : Approved staff ID} {--assets= : Images folder or ZIP inside platform} {--mapping= : JSON object of canonical:source columns} {--dry-run : Validate without writing}';

    protected $description = 'Import draft courses only; explicit staff attribution and bounded dry-run mapping report';

    public function handle(CourseImporter $importer): int
    {
        try {
            $actor = User::findOrFail($this->option('as'));
            $mapping = json_decode($this->option('mapping') ?: '{}', true, 32, JSON_THROW_ON_ERROR);
            if (! is_array($mapping) || ($mapping !== [] && array_is_list($mapping)) || collect($mapping)->contains(fn ($column) => ! is_string($column))) {
                throw new \InvalidArgumentException('Mapping must be an object of canonical:source column names.');
            }
            $report = $importer->run($actor, $this->argument('file'), $this->option('assets'), $mapping, (bool) $this->option('dry-run'));
            $this->line(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

            return $report['valid'] ? self::SUCCESS : self::FAILURE;
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
    }
}
