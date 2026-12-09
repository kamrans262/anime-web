<?php
namespace App\Console\Commands;

use App\Services\Importer\AdminImportPush;
use App\Services\Notifications\Firebase;
use Illuminate\Console\Command;

class SendAdminImportPush extends Command
{
    protected $signature='donghua:import-push {--prune}';
    protected $description='Deliver optional session-bound admin importer browser notifications';

    public function handle(AdminImportPush $push,Firebase $firebase): int
    {
        if($this->option('prune')) $push->prune();
        else $this->info('Admin push notifications sent: '.$push->run($firebase));
        return self::SUCCESS;
    }
}
