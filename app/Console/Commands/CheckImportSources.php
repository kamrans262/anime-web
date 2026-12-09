<?php
namespace App\Console\Commands;

use App\Models\EpisodeSource;
use App\Services\Importer\SourceHealth;
use Illuminate\Console\Command;

class CheckImportSources extends Command
{
    protected $signature='donghua:import-health {--limit=2}';
    protected $description='Check a bounded number of due authorized playback sources';

    public function handle(SourceHealth $health): int
    {
        if(!config('importer.health_checks_enabled')) {
            $this->info('Scheduled source health checks are disabled.');
            return self::SUCCESS;
        }
        $limit=max(1,min(2,(int)$this->option('limit')));
        $sources=EpisodeSource::query()->select('episode_sources.*')
            ->leftJoin('import_source_checks','episode_sources.id','=','import_source_checks.episode_source_id')
            ->where('episode_sources.rights_confirmed',true)
            ->whereIn('episode_sources.provider',['youtube','dailymotion'])
            ->where(fn($q)=>$q->whereNull('import_source_checks.checked_at')->orWhere('import_source_checks.checked_at','<=',now()->subDay()))
            ->orderByRaw('CASE WHEN import_source_checks.checked_at IS NULL THEN 0 ELSE 1 END')
            ->orderBy('import_source_checks.checked_at')->orderBy('episode_sources.id')->limit($limit)->get();
        foreach($sources as $source) $health->check($source);
        $this->info('Checked '.$sources->count().' source metadata record(s).');
        return self::SUCCESS;
    }
}
