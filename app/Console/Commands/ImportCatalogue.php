<?php

namespace App\Console\Commands;

use App\Services\CatalogueImporter;
use Illuminate\Console\Command;

class ImportCatalogue extends Command
{
    protected $signature = 'afiidah:import-catalogue {--dry-run}';
    protected $description = 'Import verbatim catalogue metadata; preserve editorial changes and admin state.';

    public function handle(CatalogueImporter $importer): int
    {
        try {
            $report = $importer->run((bool) $this->option('dry-run'));
            $this->line(json_encode($report, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
            return self::SUCCESS;
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
    }
}
