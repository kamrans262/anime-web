<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ImportCatalog;
use App\Services\Importer\{CatalogSnapshot,DraftImporter,WebsiteDiscovery,WebsiteMonitor};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WebsiteDiscoveryController extends Controller
{
    private function providers(): array { return array_intersect_key(CatalogSnapshot::PROVIDERS,config('importer.websites',[])); }

    public function index(Request $r,WebsiteDiscovery $web)
    {
        $providers=$this->providers();
        $provider=$r->query('provider','donghuastream');
        abort_unless(is_string($provider)&&isset($providers[$provider]),404);
        return view('admin.importer.website',['providers'=>$providers,'provider'=>$provider,'enabled'=>$web->enabled($provider),'titles'=>[],'series'=>null,'token'=>null,'page'=>1,'slug'=>is_string($r->query('slug'))?mb_substr($r->query('slug'),0,151):'','comparison'=>[]]);
    }

    public function browse(Request $r,WebsiteDiscovery $web)
    {
        $d=$r->validate(['provider'=>['required',Rule::in(array_keys($this->providers()))],'page'=>['required','integer','between:1,100']]);
        $provider=$d['provider']; $page=(int)$d['page'];
        abort_unless($web->enabled($provider),403);
        try { $titles=$web->browse($provider,$page); }
        catch(\RuntimeException $e) { return redirect()->route('admin.importer.website',['provider'=>$provider])->withErrors(['website'=>$e->getMessage()]); }
        return view('admin.importer.website',['providers'=>$this->providers(),'provider'=>$provider,'enabled'=>true,'titles'=>$titles,'series'=>null,'token'=>null,'page'=>$page,'slug'=>'','comparison'=>[]]);
    }

    public function series(Request $r,WebsiteDiscovery $web,WebsiteMonitor $monitor)
    {
        $d=$r->validate(['provider'=>['required',Rule::in(array_keys($this->providers()))],'slug'=>['required','string','regex:/^[a-z0-9][a-z0-9-]{0,150}$/D']]);
        $provider=$d['provider']; abort_unless($web->enabled($provider),403);
        try { $series=$web->series($provider,$d['slug']); }
        catch(\RuntimeException $e) { return redirect()->route('admin.importer.website',['provider'=>$provider])->withErrors(['website'=>$e->getMessage()]); }
        $catalog=ImportCatalog::where('provider',$provider)->where('external_key','web:'.$d['slug'])->first();
        try { $comparison=$catalog? $monitor->compare($catalog,$series):[]; }
        catch(ValidationException $e) { $comparison=[]; }
        $token=Str::random(48);
        Cache::put('donghua-discovery-review-'.$r->user()->id.'-'.$token,['provider'=>$provider,'slug'=>$d['slug'],'series'=>$series],now()->addMinutes(15));
        return view('admin.importer.website',['providers'=>$this->providers(),'provider'=>$provider,'enabled'=>true,'titles'=>[],'series'=>$series,'token'=>$token,'page'=>1,'slug'=>$d['slug'],'comparison'=>collect($comparison)->keyBy('number')->all(),'sourceSeason'=>$series['source_season']??$catalog?->payload['seasons'][0]['number']??1]);
    }

    public function stage(Request $r,WebsiteDiscovery $web,CatalogSnapshot $validator,DraftImporter $importer)
    {
        $d=$r->validate(['token'=>['required','string','size:48','alpha_num'],'season'=>['required','integer','between:1,999'],
            'type'=>['required',Rule::in(['series','movie'])],'status'=>['required',Rule::in(['ongoing','completed','upcoming'])],
            'confirmed'=>['accepted'],'episodes'=>['nullable','array','max:2000'],'episodes.*'=>['integer','between:1,100000','distinct'],'all'=>['nullable','boolean']]);
        $key='donghua-discovery-review-'.$r->user()->id.'-'.$d['token'];
        $saved=Cache::get($key);
        if(!$saved || !$web->enabled($saved['provider'])) throw ValidationException::withMessages(['token'=>'Review expired or website permission was disabled.']);
        $series=$saved['series']; $episodes=[];
        if(isset($series['source_season']) && $series['source_season']!==(int)$d['season']) throw ValidationException::withMessages(['season'=>'Use the season identified in the visible episode listing.']);
        foreach($series['episodes'] as $ep) if($r->boolean('all')||in_array($ep['number'],array_map('intval',$d['episodes']??[]),true)) {
            // Administrator explicitly confirms full episode status. No player URL is taken from the website.
            $candidate=['number'=>$ep['number'],'kind'=>'full','sources'=>[]];
            if(is_string($ep['path']??null) && strlen($ep['path'])<=255 && preg_match('~^/[a-z0-9][a-z0-9-]*/?$~D',$ep['path'])) $candidate['external_path']=$ep['path'];
            $episodes[]=$candidate;
        }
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
        return redirect()->route('admin.importer.review',$catalog);
    }
}
