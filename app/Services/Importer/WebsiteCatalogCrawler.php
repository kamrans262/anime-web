<?php
namespace App\Services\Importer;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class WebsiteCatalogCrawler
{
    public function __construct(private WebsiteDiscovery $web) {}

    public function available(string $provider): bool
    {
        return $this->web->enabled($provider) && is_string(config('importer.websites.'.$provider.'.catalog'));
    }

    public function start(string $provider,int $pages,int $userId): bool
    {
        if(!$this->available($provider)) throw ValidationException::withMessages(['provider'=>'No permitted catalog index configured.']);
        if($pages<1||$pages>100||($pages>1&&!config('importer.websites.'.$provider.'.pagination')))
            throw ValidationException::withMessages(['pages'=>'Invalid catalog page limit.']);
        $lock=Cache::lock('donghua-catalog-crawl-'.$provider,60);
        if(!$lock->get()) return false;
        try {
            $current=DB::table('import_website_crawls')->where('provider',$provider)->first();
            if($current && $current->status==='pending') return false;
            DB::table('import_website_crawls')->updateOrInsert(['provider'=>$provider],[
                'status'=>'pending','page_limit'=>$pages,'next_page'=>1,'pages_scanned'=>0,'last_fingerprint'=>null,
                'message'=>null,'requested_by'=>$userId,'created_at'=>now(),'updated_at'=>now(),
            ]);
            return true;
        } finally { $lock->release(); }
    }

    public function cancel(string $provider): void
    {
        DB::table('import_website_crawls')->where('provider',$provider)->where('status','pending')->update([
            'status'=>'cancelled','updated_at'=>now(),'message'=>'Cancelled by administrator.',
        ]);
    }

    public function runOne(): string
    {
        $jobs=DB::table('import_website_crawls')->where('status','pending')->orderBy('updated_at')->orderBy('id')->get();
        foreach($jobs as $job) {
            if(Cache::has('donghua-web-discovery-'.$job->provider)||DB::table('import_website_requests')->where('provider',$job->provider)->where('kind','series')->where('status','pending')->exists()) continue;
            $lock=Cache::lock('donghua-catalog-crawl-'.$job->provider,60);
            if(!$lock->get()) continue;
            try {
                $current=DB::table('import_website_crawls')->where('id',$job->id)->first();
                if(!$current||$current->status!=='pending') continue;
                if(!$this->available($job->provider)) {
                    $this->finish($job->id,'failed','Provider permission or catalog configuration is unavailable.');
                    return 'disabled';
                }
                try { $titles=$this->web->browse($job->provider,(int)$current->next_page); }
                catch(WebsiteCooldown $e) { continue; }
                catch(\Throwable $e) {
                    $this->finish($job->id,'failed','Catalog request or parsing failed; previously discovered candidates retained.');
                    return 'failed';
                }
                $slugs=array_column($titles,'slug');sort($slugs,SORT_STRING);
                $fingerprint=hash('sha256',implode("\n",$slugs));
                return DB::transaction(function()use($current,$titles,$fingerprint){
                    $job=DB::table('import_website_crawls')->where('id',$current->id)->lockForUpdate()->first();
                    if(!$job||$job->status!=='pending'||$job->next_page!==$current->next_page) return 'cancelled';
                    if($job->last_fingerprint===$fingerprint) {
                        $this->finish($job->id,'repeated','Repeated catalog page; no further traversal attempted.');
                        return 'repeated';
                    }
                    $rows=array_map(fn($title)=>['provider'=>$job->provider,'slug'=>$title['slug'],'title'=>$title['title'],
                        'listed_episode'=>$title['latest_candidate']??null,'seen_at'=>now()],$titles);
                    foreach(array_chunk($rows,100) as $chunk) DB::table('import_website_candidates')->upsert($chunk,['provider','slug'],['title','listed_episode','seen_at']);
                    $last=$job->next_page >= $job->page_limit;
                    DB::table('import_website_crawls')->where('id',$job->id)->update([
                        'status'=>$last?'completed':'pending','next_page'=>$job->next_page+1,'pages_scanned'=>$job->pages_scanned+1,
                        'last_fingerprint'=>$fingerprint,'message'=>$last?'Requested page limit reached; completeness is not certified.':null,'updated_at'=>now(),
                    ]);
                    return $last?'completed':'page_scanned';
                },3);
            } finally { $lock->release(); }
        }
        return 'idle';
    }

    private function finish(int $id,string $status,string $message): void
    {
        DB::table('import_website_crawls')->where('id',$id)->where('status','pending')->update(['status'=>$status,'message'=>$message,'updated_at'=>now()]);
    }
}
