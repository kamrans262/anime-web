<?php
namespace App\Services\Importer;

use App\Models\ImportCatalog;
use App\Services\Catalog\VideoProvider;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class WebsiteMediaScanner
{
    public function __construct(private WebsiteDiscovery $web) {}

    public function eligible(ImportCatalog $catalog): array
    {
        if(!str_starts_with($catalog->external_key,'web:')) return [];
        $items=[];
        foreach($catalog->payload['seasons'] as $season) foreach($season['episodes'] as $episode) {
            if($episode['kind']==='full'&&!empty($episode['external_path']))
                $items[]=['season'=>$season['number'],'number'=>$episode['number'],'path'=>$episode['external_path']];
        }
        return $items;
    }

    public function start(ImportCatalog $catalog,int $userId,?int $season=null,?int $from=null,?int $to=null,?array $selection=null): bool
    {
        if(!WebsiteDiscovery::mediaPermitted($catalog->provider)) throw ValidationException::withMessages(['media'=>'Authorized media discovery is not configured for this website.']);
        $lock=Cache::lock('donghua-media-scan-'.$catalog->id,60);
        if(!$lock->get()) return false;
        try {
            $existing=DB::table('import_website_media_scans')->where('catalog_id',$catalog->id)->first();
            if($existing && $existing->status==='pending') return false;
            $catalog->refresh();
            $items=$this->eligible($catalog);
            if($season!==null) $items=array_values(array_filter($items,fn($i)=>$i['season']===$season && $i['number']>=($from??1) && $i['number']<=($to??100000)));
            if($selection!==null) $items=array_values(array_filter($items,fn($i)=>in_array($i['season'].':'.$i['number'],$selection,true)));
            if(!$items || count($items)>2000) throw ValidationException::withMessages(['media'=>'No eligible reviewed episode-page paths, or too many episodes.']);
            DB::table('import_website_media_scans')->updateOrInsert(['catalog_id'=>$catalog->id],[
                'status'=>'pending','items'=>json_encode($items,JSON_THROW_ON_ERROR),'total'=>count($items),
                'processed'=>0,'found'=>0,'added'=>0,'empty'=>0,'consecutive_empty'=>0,'truncated'=>0,
                'message'=>null,'requested_by'=>$userId,'created_at'=>now(),'updated_at'=>now(),
            ]);
            return true;
        } finally { $lock->release(); }
    }

    public function cancel(ImportCatalog $catalog): void
    {
        DB::table('import_website_media_scans')->where('catalog_id',$catalog->id)->where('status','pending')->update([
            'status'=>'cancelled','message'=>'Cancelled by administrator.','updated_at'=>now(),
        ]);
    }

    public function runOne(): string
    {
        $jobs=DB::table('import_website_media_scans')->where('status','pending')->orderBy('updated_at')->orderBy('id')->get();
        foreach($jobs as $job) {
            $catalog=ImportCatalog::find($job->catalog_id);
            if(!$catalog) continue;
            if(Cache::has('donghua-web-discovery-'.$catalog->provider)) continue;
            $lock=Cache::lock('donghua-media-scan-'.$catalog->id,60);
            if(!$lock->get()) continue;
            try {
                $job=DB::table('import_website_media_scans')->where('id',$job->id)->first();
                if(!$job || $job->status!=='pending') continue;
                if(!WebsiteDiscovery::mediaPermitted($catalog->provider)) {
                    $this->stop($job->id,'Website media permission is unavailable.');return 'disabled';
                }
                $items=json_decode($job->items,true,32,JSON_THROW_ON_ERROR);
                $item=$items[$job->processed]??null;
                if(!$item) { $this->stop($job->id,'Review state is incomplete.');return 'failed'; }
                $catalog->refresh();
                if(!in_array($item,$this->eligible($catalog),true)) {
                    $this->stop($job->id,'Reviewed episode path changed. Reload and review.');return 'failed';
                }
                try { $result=$this->web->episodeMedia($catalog->provider,substr($catalog->external_key,4),$item['number'],$item['path']); }
                catch(WebsiteCooldown $e) { continue; }
                catch(\Throwable $e) {
                    $this->stop($job->id,'Episode request, access policy or identity check failed; prior candidates retained.');return 'failed';
                }
                return DB::transaction(function()use($job,$catalog,$item,$result){
                    $current=DB::table('import_website_media_scans')->where('id',$job->id)->lockForUpdate()->first();
                    if(!$current || $current->status!=='pending' || $current->processed!==$job->processed) return 'cancelled';
                    $catalog=ImportCatalog::whereKey($catalog->id)->lockForUpdate()->firstOrFail();
                    if(!WebsiteDiscovery::mediaPermitted($catalog->provider)||!in_array($item,$this->eligible($catalog),true)) {
                        $this->stop($job->id,'Permission or reviewed path changed.');return 'failed';
                    }
                    $payload=$catalog->payload;
                    $added=0;$overflow=max(0,$result['total']-count($result['sources']));
                    foreach($payload['seasons'] as &$season) if($season['number']===$item['season']) {
                        foreach($season['episodes'] as &$episode) if($episode['number']===$item['number']) {
                            $sources=collect($episode['sources']??[])->keyBy(fn($source)=>VideoProvider::identity($source['url'])??$source['url']);
                            foreach($result['sources'] as $candidate) {
                                $key=VideoProvider::identity($candidate['url']);
                                if($key===null || $sources->has($key)) continue;
                                if($sources->count()>=VideoProvider::MAX_SOURCES) { $overflow++;continue; }
                                $sources->put($key,$candidate);$added++;
                            }
                            $episode['sources']=$sources->values()->all();
                            break;
                        }
                        unset($episode);
                        break;
                    }
                    unset($season);
                    if(strlen(json_encode($payload,JSON_THROW_ON_ERROR))>2000000) {
                        $this->stop($job->id,'Catalog payload limit reached. Existing candidates retained.');return 'failed';
                    }
                    if($added) $catalog->update(['payload'=>$payload]);
                    $processed=$current->processed+1;$found=$result['total']>0;
                    $emptyStreak=$found?0:$current->consecutive_empty+1;
                    $status=$processed>=$current->total?'completed':($emptyStreak>=3?'stopped':'pending');
                    DB::table('import_website_media_scans')->where('id',$job->id)->update([
                        'status'=>$status,'processed'=>$processed,'found'=>$current->found+(int)$found,'added'=>$current->added+$added,
                        'empty'=>$current->empty+(int)!$found,'consecutive_empty'=>$emptyStreak,'truncated'=>$current->truncated+$overflow,
                        'message'=>$status==='stopped'?'Three consecutive pages lacked supported explicit embeds; review provider compatibility.':null,'updated_at'=>now(),
                    ]);
                    return $status==='pending'?'episode_scanned':$status;
                },3);
            } finally { $lock->release(); }
        }
        return 'idle';
    }

    private function stop(int $id,string $message): void
    {
        DB::table('import_website_media_scans')->where('id',$id)->where('status','pending')->update(['status'=>'failed','message'=>$message,'updated_at'=>now()]);
    }
}
