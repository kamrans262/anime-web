<?php
namespace App\Console\Commands;

use App\Services\Importer\WebsiteMonitor;
use Illuminate\Console\Command;

class ScanImportWebsites extends Command
{
    protected $signature='donghua:import-web-monitor';
    protected $description='Check one due, permissioned, mapped website series for factual episode candidates';

    public function handle(WebsiteMonitor $monitor): int
    {
        $catalog=$monitor->due();
        if(!$catalog) { $this->info('No permissioned mapped series due.'); return self::SUCCESS; }
        $this->info('Website observation: '.$monitor->scan($catalog));
        return self::SUCCESS;
    }
}
