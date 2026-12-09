<?php
namespace App\Console\Commands;

use App\Services\Importer\DraftImporter;
use Illuminate\Console\Command;

class ProcessImports extends Command
{
    protected $signature='donghua:import-process {--limit=15}';
    protected $description='Process a bounded batch of approved draft imports';

    public function handle(DraftImporter $importer): int
    {
        $limit=max(1,min(30,(int)$this->option('limit')));
        $this->info('Processed import work units: '.$importer->process($limit));
        return self::SUCCESS;
    }
}
