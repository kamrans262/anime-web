<?php
namespace App\Console\Commands;

use App\Services\Importer\WebsiteMediaScanner;
use Illuminate\Console\Command;

class ScanWebsiteMedia extends Command
{
    protected $signature='donghua:import-web-media';
    protected $description='Review one permissioned episode page for explicit official embed candidates';
    public function handle(WebsiteMediaScanner $scanner): int
    {
        $this->info('Media observation: '.$scanner->runOne());
        return self::SUCCESS;
    }
}
