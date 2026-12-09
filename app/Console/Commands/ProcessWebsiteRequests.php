<?php
namespace App\Console\Commands;

use App\Services\Importer\InteractiveDiscovery;
use Illuminate\Console\Command;

class ProcessWebsiteRequests extends Command
{
    protected $signature='donghua:import-web-request';
    protected $description='Process one queued administrator website discovery request';

    public function handle(InteractiveDiscovery $discovery): int
    {
        $this->info('Website request: '.$discovery->runOne());
        return self::SUCCESS;
    }
}
