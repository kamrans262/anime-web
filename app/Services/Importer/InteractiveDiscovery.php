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
        return $until===null?0:($until===1?60:max(0,min(60,(int)$until-now()->timestamp)));
    }

    private function key(string $provider,string $kind,string $target): string
    {
        return 'donghua-interactive-v1-'.hash('sha256',$provider.'|'.$kind.'|'.$target);
    }

    public function cached(string $provider,string $kind,string $target): ?array
    {
        if(!$this->web->enabled($provider)) return null;
        $data=Cache::get($this->key($provider,$kind,$target));
        return is_array($data)?$data:null;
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
        return $result;
    }

    public function current(int $userId,string $provider): ?object
    {
        return DB::table('import_website_requests')->where('user_id',$userId)->where('provider',$provider)->first();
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
            if($row->status==='pending') return $row;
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
        $jobs=DB::table('import_website_requests')->where('status','pending')->orderBy('created_at')->orderBy('id')->limit(50)->get();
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
                try { $this->load($job->provider,$job->kind,$job->target); }
                catch(WebsiteCooldown $e) { continue; }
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
