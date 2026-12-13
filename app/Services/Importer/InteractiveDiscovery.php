<?php
namespace App\Services\Importer;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

final class InteractiveDiscovery
{
    public function __construct(private WebsiteDiscovery $web) {}

    public function remaining(string $provider): int
    {
        $until=Cache::get('donghua-web-discovery-'.$provider);
        return $until===null?0:($until===1?60:max(0,(int)$until-now()->timestamp));
    }

    public function cooldownInfo(string $provider): array
    {
        $remaining=$this->remaining($provider);
        $reason=$remaining?Cache::get('donghua-web-discovery-'.$provider.'-reason'):null;
        if(!is_array($reason))$reason=['kind'=>$remaining>60?'unknown':'normal','message'=>$remaining>60?'An earlier extended source cooldown is active; the original response was not recorded.':'Normal request spacing.'];
        return $reason+['remaining'=>$remaining,'blocked'=>$remaining>0&&($remaining>60||in_array($reason['kind'],['http','policy'],true))];
    }

    public function blockedMessage(string $provider): ?string
    {
        $info=$this->cooldownInfo($provider);
        if(!$info['blocked'])return null;
        return $info['message'].' New requests are paused until the source is available. Use cached results or select another website.';
    }

    public function settleBlocked(int $userId,string $provider): void
    {
        $job=$this->current($userId,$provider);
        if(!$job||$job->status!=='pending')return;
        if($this->cached($provider,$job->kind,$job->target)!==null){
            $this->finish($job,'completed',null);return;
        }
        if($message=$this->blockedMessage($provider))$this->finish($job,'failed',$message);
    }

    private function key(string $provider,string $kind,string $target): string
    {
        return 'donghua-interactive-v1-'.hash('sha256',$provider.'|'.$kind.'|'.$target);
    }

    public function cached(string $provider,string $kind,string $target): ?array
    {
        if(!$this->web->enabled($provider)) return null;
        $data=Cache::get($this->key($provider,$kind,$target));
        if(is_array($data))return $data;
        if($this->blockedMessage($provider)!==null){
            $old=Cache::get($this->key($provider,$kind,$target).'-last');
            if(is_array($old))return $old+['stale'=>true];
        }
        return null;
    }

    public function load(string $provider,string $kind,string $target): array
    {
        if(!$this->web->enabled($provider)) throw new RuntimeException('Website discovery is disabled.');
        if(!in_array($kind,['browse','series'],true)) throw new RuntimeException('Invalid discovery action.');
        $cached=$this->cached($provider,$kind,$target);
        if($cached!==null) return $cached;
        $data=$kind==='browse'?$this->web->browse($provider,(int)$target):$this->web->series($provider,$target);
        // An interactive browse also populates the existing searchable catalog,
        // eliminating the separate discovery-job step for the page just inspected.
        if($kind==='browse') {
            $rows=array_map(fn($title)=>['provider'=>$provider,'slug'=>$title['slug'],'title'=>$title['title'],
                'listed_episode'=>$title['latest_candidate']??null,'seen_at'=>now()],$data);
            foreach(array_chunk($rows,100) as $chunk)
                DB::table('import_website_candidates')->upsert($chunk,['provider','slug'],['title','listed_episode','seen_at']);
        }
        $result=['data'=>$data,'observed_at'=>now()->timestamp];
        Cache::put($this->key($provider,$kind,$target),$result,now()->addMinutes($kind==='browse'?15:5));
        Cache::put($this->key($provider,$kind,$target).'-last',$result,now()->addDay());
        return $result;
    }

    public function current(int $userId,string $provider): ?object
    {
        return DB::table('import_website_requests')->where('user_id',$userId)->where('provider',$provider)->first();
    }

    public function prioritizeSeries(int $userId,string $provider,string $slug): void
    {
        DB::table('import_website_requests')->where('user_id',$userId)->where('provider',$provider)->where('status','pending')
            ->where(fn($q)=>$q->where('kind','!=','series')->orWhere('target','!=',$slug))
            ->update(['status'=>'cancelled','message'=>'Replaced by a direct series inspection.','updated_at'=>now()]);
        // Stop this administrator's previous whole-catalog crawl, not other administrators' jobs.
        DB::table('import_website_crawls')->where('provider',$provider)->where('requested_by',$userId)->where('status','pending')
            ->update(['status'=>'cancelled','message'=>'Replaced by direct series inspection.','updated_at'=>now()]);
    }

    public function request(int $userId,string $provider,string $kind,string $target): object
    {
        abort_unless($this->web->enabled($provider),403);
        // Only one outstanding request per administrator and provider; repeated clicks reuse it.
        return DB::transaction(function()use($userId,$provider,$kind,$target){
            DB::table('import_website_requests')->insertOrIgnore([
                'user_id'=>$userId,'provider'=>$provider,'kind'=>$kind,'target'=>$target,'request_key'=>Str::random(32),
                'status'=>'pending','created_at'=>now(),'updated_at'=>now(),
            ]);
            $row=DB::table('import_website_requests')->where('user_id',$userId)->where('provider',$provider)->lockForUpdate()->first();
            if($row->status==='pending' && ($kind!=='series'||($row->kind==='series'&&$row->target===$target))) return $row;
            DB::table('import_website_requests')->where('id',$row->id)->update([
                'kind'=>$kind,'target'=>$target,'request_key'=>Str::random(32),'status'=>'pending','message'=>null,
                'created_at'=>now(),'updated_at'=>now(),
            ]);
            return $this->current($userId,$provider);
        },3);
    }

    public function cancel(int $userId,string $provider,string $key): void
    {
        DB::table('import_website_requests')->where('user_id',$userId)->where('provider',$provider)
            ->where('request_key',$key)->where('status','pending')->update(['status'=>'cancelled','updated_at'=>now()]);
    }

    public function runOne(): string
    {
        DB::table('import_website_requests')->where('status','pending')->where('created_at','<',now()->subMinutes(15))
            ->update(['status'=>'failed','message'=>'Request expired. Select the title or catalog page again.','updated_at'=>now()]);
        DB::table('import_website_requests')->where('status','!=','pending')->where('updated_at','<',now()->subDay())->delete();
        $jobs=DB::table('import_website_requests')->where('status','pending')->orderByRaw("CASE WHEN kind = 'series' THEN 0 ELSE 1 END")->orderBy('created_at')->orderBy('id')->limit(50)->get();
        foreach($jobs as $job) {
            $lock=Cache::lock('donghua-interactive-job-'.$job->id,60);
            if(!$lock->get()) continue;
            try {
                $current=$this->current($job->user_id,$job->provider);
                if(!$current||$current->request_key!==$job->request_key||$current->status!=='pending') continue;
                $user=User::find($job->user_id);
                if(!$user||!$user->isAdmin()||!$user->canAccessAdmin()||!$this->web->enabled($job->provider)) {
                    $this->finish($job,'failed','Administrator access or website permission is unavailable.'); return 'disabled';
                }
                if($this->cached($job->provider,$job->kind,$job->target)===null && ($message=$this->blockedMessage($job->provider))){
                    $this->finish($job,'failed',$message);continue;
                }
                try { $this->load($job->provider,$job->kind,$job->target); }
                catch(WebsiteCooldown $e) { if($message=$this->blockedMessage($job->provider))$this->finish($job,'failed',$message);continue; }
                catch(WebsiteHttpException $e){
                    $this->finish($job,'failed',$this->blockedMessage($job->provider)??$e->getMessage());continue;
                }
                catch(\Throwable $e) {
                    $this->finish($job,'failed','Website request or parsing failed. Your previous catalog is retained.'); return 'failed';
                }
                $this->finish($job,'completed',null);
                return 'completed';
            } finally { $lock->release(); }
        }
        return 'idle';
    }

    private function finish(object $job,string $status,?string $message): void
    {
        DB::table('import_website_requests')->where('id',$job->id)->where('request_key',$job->request_key)->where('status','pending')
            ->update(['status'=>$status,'message'=>$message,'updated_at'=>now()]);
    }
}
