<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ImportCatalog;
use App\Services\Importer\{CatalogSnapshot,DraftImporter,WebsiteDiscovery,WebsiteMonitor,WebsiteCooldown,InteractiveDiscovery};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WebsiteDiscoveryController extends Controller
{
    private function providers(): array { return array_intersect_key(CatalogSnapshot::PROVIDERS,config('importer.websites',[])); }

    private function render(Request $r,string $provider,InteractiveDiscovery $interactive,WebsiteDiscovery $web,WebsiteMonitor $monitor,?array $result=null,string $slug='',?string $notice=null)
    {
        $enabled=$web->enabled($provider);
        $page=(int)$r->session()->get('website_discovery_page_'.$provider,1);
        $page=max(1,min(100,$page));
        $direct=$slug!=='' || $r->query('mode')==='series';
        $cached=$enabled&&!$direct?$interactive->cached($provider,'browse',(string)$page):null;
        $interactive->settleBlocked($r->user()->id,$provider);
        $job=$interactive->current($r->user()->id,$provider);
        $series=$enabled&&$result!==null?$result['data']:null;
        $token=null;$comparison=[];$sourceSeason=1;
        if($series!==null) {
            $catalog=ImportCatalog::where('provider',$provider)->where('external_key','web:'.$slug)->first();
            try { $comparison=$catalog?$monitor->compare($catalog,$series):[]; }
            catch(ValidationException $e) { $comparison=[]; }
            $token=Str::random(48);
            Cache::put('donghua-discovery-review-'.$r->user()->id.'-'.$token,['provider'=>$provider,'slug'=>$slug,'series'=>$series],now()->addMinutes(15));
            $sourceSeason=$series['source_season']??$catalog?->payload['seasons'][0]['number']??1;
        }
        return view('admin.importer.website',['providers'=>$this->providers(),'provider'=>$provider,'enabled'=>$enabled,
            'titles'=>$cached['data']??[],'catalogObserved'=>$cached['observed_at']??null,'seriesObserved'=>$result['observed_at']??null,
            'direct'=>$direct,'series'=>$series,'token'=>$token,'page'=>$page,'slug'=>$slug,'comparison'=>collect($comparison)->keyBy('number')->all(),
            'sourceSeason'=>$sourceSeason,'job'=>$job,'cooldown'=>$interactive->remaining($provider),'cooldownInfo'=>$interactive->cooldownInfo($provider),'catalogStale'=>$cached['stale']??false,'seriesStale'=>$result['stale']??false,'notice'=>$notice]);
    }

    public function index(Request $r,WebsiteDiscovery $web,InteractiveDiscovery $interactive,WebsiteMonitor $monitor)
    {
        $provider=$r->query('provider','donghuaworld');
        abort_unless(is_string($provider)&&isset($this->providers()[$provider]),404);
        $slug=is_string($r->query('slug'))?mb_substr($r->query('slug'),0,151):'';
        $job=$interactive->current($r->user()->id,$provider);
        $result=null;$notice=$r->session()->get('notice');
        if($web->enabled($provider) && $slug!=='' && preg_match('/^[a-z0-9][a-z0-9-]{0,150}$/D',$slug)) $result=$interactive->cached($provider,'series',$slug);
        if($web->enabled($provider)&&$job&&$job->request_key===$r->query('request')&&$job->status==='completed') {
            $cached=$interactive->cached($provider,$job->kind,$job->target);
            if(!$cached) $notice='Cached result expired. Select the catalog page or title again.';
            elseif($job->kind==='browse') $r->session()->put('website_discovery_page_'.$provider,(int)$job->target);
            else { $result=$cached;$slug=$job->target; }
        }
        return $this->render($r,$provider,$interactive,$web,$monitor,$result,$slug,$notice);
    }

    private function enqueue(Request $r,InteractiveDiscovery $interactive,string $provider,string $kind,string $target)
    {
        if($message=$interactive->blockedMessage($provider)){
            $interactive->settleBlocked($r->user()->id,$provider);
            return redirect()->route('admin.importer.website',['provider'=>$provider]+($kind==='series'?['slug'=>$target]:[]))->withErrors(['website'=>$message]);
        }
        $job=$interactive->request($r->user()->id,$provider,$kind,$target);
        $redirect=redirect()->route('admin.importer.website',['provider'=>$provider,'request'=>$job->request_key]+($job->kind==='series'?['slug'=>$job->target,'mode'=>'series']:[]));
        if($job->kind!==$kind || $job->target!==$target) $redirect->with('notice','An earlier request is still queued. Finish or cancel it before selecting another title.');
        return $redirect;
    }

    public function browse(Request $r,WebsiteDiscovery $web,InteractiveDiscovery $interactive,WebsiteMonitor $monitor)
    {
        $d=$r->validate(['provider'=>['required',Rule::in(array_keys($this->providers()))],'page'=>['required','integer','between:1,100']]);
        $provider=$d['provider'];$page=(int)$d['page'];
        abort_unless($web->enabled($provider),403);
        if(!is_string(config('importer.websites.'.$provider.'.catalog'))||($page>1&&!config('importer.websites.'.$provider.'.pagination')))
            throw ValidationException::withMessages(['website'=>'Invalid catalog page.']);
        $job=$interactive->current($r->user()->id,$provider);
        if($job&&$job->status==='pending' && !$interactive->cached($provider,'browse',(string)$page)) return $this->enqueue($r,$interactive,$provider,'browse',(string)$page);
        try { $interactive->load($provider,'browse',(string)$page); }
        catch(WebsiteCooldown $e) { return $this->enqueue($r,$interactive,$provider,'browse',(string)$page); }
        catch(\RuntimeException $e) { return redirect()->route('admin.importer.website',['provider'=>$provider])->withErrors(['website'=>$e->getMessage()]); }
        $r->session()->put('website_discovery_page_'.$provider,$page);
        return $this->render($r,$provider,$interactive,$web,$monitor);
    }

    public function series(Request $r,WebsiteDiscovery $web,WebsiteMonitor $monitor,InteractiveDiscovery $interactive)
    {
        // An exact HTTPS series URL selects its provider automatically.
        // A supplied URL is never passed to the transport.
        $value=$r->input('slug');
        if(is_string($value)) {
            $value=trim($value);
            foreach(config('importer.websites',[]) as $id=>$site) {
                if(!isset($this->providers()[$id],$site['host'],$site['series_prefix'])) continue;
                $prefix=preg_quote($site['series_prefix'],'~');
                $host=preg_quote($site['host'],'~');
                if(preg_match('~^https://'.$host.$prefix.'([a-z0-9][a-z0-9-]{0,150})/?$~D',$value,$m)) {
                    $r->merge(['provider'=>$id,'slug'=>$m[1]]);
                    break;
                }
            }
            if(!$r->has('provider')) $r->merge(['provider'=>'donghuaworld']);
        }
        $d=$r->validate(['provider'=>['required',Rule::in(array_keys($this->providers()))],'slug'=>['required','string','regex:/^[a-z0-9][a-z0-9-]{0,150}$/D',Rule::notIn(['anime','anime-list','list-mode','page','search','schedule','release-date','contact','privacy-policy','terms','dmca','login','register','about-us']), 'not_regex:/-episode-[0-9]/i']]);
        $provider=$d['provider'];$slug=$d['slug'];
        abort_unless($web->enabled($provider),403);
        $interactive->prioritizeSeries($r->user()->id,$provider,$slug);
        $job=$interactive->current($r->user()->id,$provider);
        if($job&&$job->status==='pending' && !$interactive->cached($provider,'series',$slug)) return $this->enqueue($r,$interactive,$provider,'series',$slug);
        try { $result=$interactive->load($provider,'series',$slug); }
        catch(WebsiteCooldown $e) { return $this->enqueue($r,$interactive,$provider,'series',$slug); }
        catch(\RuntimeException $e) { return redirect()->route('admin.importer.website',['provider'=>$provider,'slug'=>$slug])->withErrors(['website'=>$e->getMessage()]); }
        return $this->render($r,$provider,$interactive,$web,$monitor,$result,$slug);
    }

    public function status(Request $r,InteractiveDiscovery $interactive,WebsiteDiscovery $web)
    {
        $d=$r->validate(['provider'=>['required',Rule::in(array_keys($this->providers()))],'request'=>['required','string','size:32','alpha_num']]);
        $interactive->settleBlocked($r->user()->id,$d['provider']);
        $job=$interactive->current($r->user()->id,$d['provider']);
        abort_unless($job&&$job->request_key===$d['request'],404);
        return response()->json(['status'=>$web->enabled($d['provider'])?$job->status:'disabled','cooldown'=>$interactive->remaining($d['provider']),'reason'=>$interactive->cooldownInfo($d['provider']),'message'=>$job->message]);
    }

    public function cancel(Request $r,InteractiveDiscovery $interactive)
    {
        $d=$r->validate(['provider'=>['required',Rule::in(array_keys($this->providers()))],'request'=>['required','string','size:32','alpha_num']]);
        $interactive->cancel($r->user()->id,$d['provider'],$d['request']);
        return redirect()->route('admin.importer.website',['provider'=>$d['provider']]);
    }

    public function stage(Request $r,WebsiteDiscovery $web,CatalogSnapshot $validator,DraftImporter $importer,\App\Services\Importer\WebsiteMediaScanner $scanner)
    {
        $d=$r->validate(['token'=>['required','string','size:48','alpha_num'],'season'=>['required','integer','between:1,999'],
            'type'=>['required',Rule::in(['series','movie'])],'status'=>['required',Rule::in(['ongoing','completed','upcoming'])],
            'confirmed'=>['accepted'],'episodes'=>['nullable','array','max:2000'],'episodes.*'=>['integer','between:1,100000','distinct'],'all'=>['nullable','boolean'],'action'=>['nullable',Rule::in(['metadata','media'])],'media_confirmed'=>['nullable','boolean']]);
        $key='donghua-discovery-review-'.$r->user()->id.'-'.$d['token'];
        $saved=Cache::get($key);
        if(!$saved || !$web->enabled($saved['provider'])) throw ValidationException::withMessages(['token'=>'Review expired or website permission was disabled.']);
        $scan=($d['action']??'metadata')==='media';
        if($scan && (!WebsiteDiscovery::mediaPermitted($saved['provider']) || !$r->boolean('media_confirmed'))) throw ValidationException::withMessages(['media'=>'Authorized media access must be configured and confirmed before scanning.']);
        $series=$saved['series']; $episodes=[];
        if(isset($series['source_season']) && $series['source_season']!==(int)$d['season']) throw ValidationException::withMessages(['season'=>'Use the season identified in the visible episode listing.']);
        foreach($series['episodes'] as $ep) if($r->boolean('all')||in_array($ep['number'],array_map('intval',$d['episodes']??[]),true)) {
            // Administrator explicitly confirms full episode status. No player URL is taken from the website.
            $candidate=['number'=>$ep['number'],'kind'=>'full','sources'=>[]];
            if(is_string($ep['path']??null) && strlen($ep['path'])<=255 && preg_match('~^/(?:watch/)?[a-z0-9][a-z0-9-]*/?$~D',$ep['path'])) $candidate['external_path']=$ep['path'];
            $episodes[]=$candidate;
        }
        $selection=array_values(array_map(fn($ep)=>(int)$d['season'].':'.$ep['number'],array_filter($episodes,fn($ep)=>!empty($ep['external_path']))));
        if($scan && !$selection) throw ValidationException::withMessages(['episodes'=>'Select at least one episode with a reviewed page path.']);
        $externalKey='web:'.$saved['slug'];
        $catalog=DB::transaction(function()use($saved,$externalKey,$series,$episodes,$d,$validator,$importer,$r){
        $existing=ImportCatalog::where('provider',$saved['provider'])->where('external_key',$externalKey)->lockForUpdate()->first();
        if($existing && mb_strtolower(trim($existing->title))!==mb_strtolower(trim($series['title'])))
            throw ValidationException::withMessages(['token'=>'Series title changed. Review its identity before updating.']);
        if($existing && ($existing->payload['seasons'][0]['number']??null)!==(int)$d['season'])
            throw ValidationException::withMessages(['season'=>'Use the previously confirmed source season.']);
        // Merge only previously confirmed factual listings. Do not remove earlier episodes or licensed feed data.
        $merged=collect($existing?->payload['seasons'][0]['episodes']??[])->keyBy('number');
        foreach($episodes as $ep) {
            $previous=$merged->get($ep['number']);
            if(!$previous) $merged->put($ep['number'],$ep);
            elseif(!empty($ep['external_path'])) {
                if(!empty($previous['external_path']) && $previous['external_path']!==$ep['external_path'])
                    throw ValidationException::withMessages(['episodes'=>'An episode page path changed. Existing confirmed data was retained.']);
                $previous['external_path']=$ep['external_path'];
                $merged->put($ep['number'],$previous);
            }
        }
        $payload=['animes'=>[['key'=>$externalKey,'title'=>$series['title'],'type'=>$d['type'],'status'=>$d['status'],
            'seasons'=>[['number'=>(int)$d['season'],'episodes'=>$merged->sortKeys()->values()->all()]]]]];
        $titles=$validator->parse(json_encode($payload,JSON_THROW_ON_ERROR),true);
        $importer->stage($saved['provider'],$titles,$r->user()->id);
        return ImportCatalog::where('provider',$saved['provider'])->where('external_key',$externalKey)->firstOrFail();
        },3);
        Cache::forget($key);
        $redirect=redirect()->route('admin.importer.review',$catalog);
        if($scan) {
            try { $started=$scanner->start($catalog,$r->user()->id,null,null,null,$selection); }
            catch(ValidationException $e) { return $redirect->withErrors($e->errors()); }
            return $redirect->with('success',$started?'Selected episodes saved. Video source discovery queued.':'A scan is already running for this title. Wait for it to finish or cancel it before starting another selection.');
        }
        return $redirect;
    }
}
