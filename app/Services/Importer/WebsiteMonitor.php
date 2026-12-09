<?php
namespace App\Services\Importer;

use App\Models\ImportCatalog;
use Illuminate\Validation\ValidationException;

final class WebsiteMonitor
{
    public function __construct(private WebsiteDiscovery $web,private ImportAlerts $alerts) {}

    public function compare(ImportCatalog $catalog,array $series): array
    {
        // Do not match a renamed or unrelated series automatically.
        if(mb_strtolower(trim($catalog->title))!==mb_strtolower(trim($series['title']))) return [];
        if(!$catalog->anime_id) return [];
        $sourceSeason=$catalog->payload['seasons'][0]['number']??null;
        if(!$sourceSeason) return [];
        if(isset($series['source_season']) && $series['source_season']!==$sourceSeason) throw ValidationException::withMessages(['mapping'=>'Observed website season differs from the saved source season.']);
        $mapping=NumberMapping::resolve($catalog);
        $anime=$catalog->anime;
        if(!$anime) return [];
        $seasons=$anime->seasons()->with('episodes:id,season_id,number')->get()->keyBy('number');
        $rows=[];
        foreach($series['episodes'] as $episode) {
            $dest=NumberMapping::destination($mapping,$sourceSeason,$episode['number']);
            if($dest['number']<1||$dest['number']>100000) continue;
            $season=$seasons->get($dest['season']);
            $exists=$season && $season->episodes->contains('number',$dest['number']);
            $rows[]=['season'=>$sourceSeason,'number'=>$episode['number'],'destination_season'=>$dest['season'],
                'destination_number'=>$dest['number'],'status'=>$exists?'exists':'missing'];
        }
        return $rows;
    }

    public function due(): ?ImportCatalog
    {
        $providers=array_values(array_filter(['donghuastream','animexin','anime4i','lucifer','animecube'],fn($p)=>$this->web->enabled($p)));
        if(!$providers) return null;
        return ImportCatalog::whereIn('provider',$providers)->where('external_key','like','web:%')
            ->whereNotNull('anime_id')->where(fn($q)=>$q->whereNull('web_checked_at')->orWhere('web_checked_at','<=',now()->subHours(6)))
            ->orderByRaw('CASE WHEN web_checked_at IS NULL THEN 0 ELSE 1 END')
            ->orderBy('web_checked_at')->orderBy('id')->first();
    }

    public function scan(ImportCatalog $catalog): string
    {
        $status='unverified';
        try {
            $series=$this->web->series($catalog->provider,substr($catalog->external_key,4));
            if(mb_strtolower(trim($catalog->title))!==mb_strtolower(trim($series['title']))) $status='title_conflict';
            elseif(!$series['episodes']) $status='no_candidates';
            else {
                $rows=$this->compare($catalog,$series);
                $this->alerts->record($catalog,$rows,'website_candidate');
                $status='observed';
            }
        } catch(WebsiteCooldown $e) { return 'cooldown'; }
        catch(ValidationException $e) { $status='mapping_conflict'; }
        catch(\Throwable $e) { /* Never log remote documents or query strings. */ }
        $catalog->update(['web_checked_at'=>now(),'web_scan_status'=>$status]);
        return $status;
    }
}
