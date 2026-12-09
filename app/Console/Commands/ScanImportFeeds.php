<?php
namespace App\Console\Commands;

use App\Services\Importer\FeedScanner;
use Illuminate\Console\Command;

class ScanImportFeeds extends Command
{
    protected $signature='donghua:import-scan {--provider=}';
    protected $description='Scan at most one configured authorized JSON catalog feed';

    public function handle(FeedScanner $scanner): int
    {
        $provider=$this->option('provider') ?: $scanner->nextDue();
        if(!$provider) { $this->info('No authorized feed due.'); return self::SUCCESS; }
        $scan=$scanner->scan($provider);
        if(!$scan) { $this->warn('Feed disabled or already scanning.'); return self::SUCCESS; }
        $this->info('Scan '.$scan->status.'. Titles staged: '.$scan->titles);
        return $scan->status==='success'?self::SUCCESS:self::FAILURE;
    }
}
