<?php
namespace App\Console\Commands;

use App\Services\Importer\WebsiteCatalogCrawler;
use Illuminate\Console\Command;

class ScanWebsiteCatalogs extends Command
{
    protected $signature='donghua:import-web-catalog';
    protected $description='Process one queued permitted website catalog page';
    public function handle(WebsiteCatalogCrawler $crawler): int
    {
        $this->info('Catalog observation: '.$crawler->runOne());
        return self::SUCCESS;
    }
}
