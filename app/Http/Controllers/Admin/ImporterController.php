<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Anime,ImportCatalog,ImportBatch,ImportScan};
use App\Services\Importer\{CatalogSnapshot,DraftImporter,FeedScanner,NumberMapping,AnimeMatcher,EpisodeSelection};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ImporterController extends Controller
{
    public function index(Request $request,FeedScanner $scanner,DraftImporter $importer)
    {
        $providers=CatalogSnapshot::PROVIDERS;
        $provider=$request->query('provider','donghuaworld');
        if(is_string($provider)&&in_array($provider,['anime4i','animecube','donghuastream','lucifer'],true))
            return redirect()->route('admin.importer.index')->with('success','This source is retired. Previously imported episodes are retained.');
        abort_unless(is_string($provider)&&($provider==='all'||isset($providers[$provider])),404);
        $q=$request->query('q','');
        $q=is_string($q)?mb_substr(trim($q),0,100):'';
        $catalogs=ImportCatalog::query()->whereIn('provider',array_keys($providers))->when($provider!=='all',fn($b)=>$b->where('provider',$provider))->with('anime')
            ->when($q!=='',fn($b)=>$b->where('title','like','%'.$q.'%'))
            ->orderBy('title')->paginate(10)->withQueryString();
        $comparisons=[];
        foreach($catalogs as $catalog) {
            try {
                $rows=collect($importer->comparison($catalog,$catalog->anime));
                $comparisons[$catalog->id]=['counts'=>$rows->countBy('status'),'examples'=>$rows->where('status','missing')->sortByDesc('release_date')->take(5)->values(),'conflict'=>false];
            } catch(ValidationException $e) {
                $comparisons[$catalog->id]=['counts'=>[],'examples'=>collect(),'conflict'=>true];
            }
        }
        $batches=ImportBatch::with('anime')->latest('id')->limit(15)->get();
        $feedEnabled=$provider!=='all' && $scanner->enabled($provider);
        $enabledFeeds=collect(array_keys($providers))->filter(fn($p)=>$scanner->enabled($p))->values();
        $scans=ImportScan::query()->when($provider!=='all',fn($b)=>$b->where('provider',$provider))->latest('id')->limit(10)->get();
        $queuedScans=\Illuminate\Support\Facades\DB::table('import_scan_requests')->pluck('provider');
        return view('admin.importer.index',compact('providers','provider','q','catalogs','batches','feedEnabled','scans','comparisons','enabledFeeds','queuedScans'));
    }

    public function scanAll(Request $r,FeedScanner $scanner)
    {
        $count=$scanner->requestAll($r->user()->id);
        return redirect()->route('admin.importer.index',['provider'=>'all'])->with('success',$count.' new authorized feed scan requests queued. Disabled sources are not contacted.');
    }

    public function scan(Request $r,FeedScanner $scanner)
    {
        $d=$r->validate(['provider'=>['required',Rule::in(array_keys(CatalogSnapshot::PROVIDERS))]]);
        if(!$scanner->enabled($d['provider'])) throw ValidationException::withMessages(['provider'=>'No authorized feed is configured for this source.']);
        $scan=$scanner->scan($d['provider'],$r->user()->id);
        $redirect=redirect()->route('admin.importer.index',['provider'=>$d['provider']]);
        if(!$scan || $scan->status!=='success') return $redirect->withErrors(['provider'=>'Scan unavailable, failed or already running. Existing catalog retained.']);
        return $redirect->with('success',$scan->titles.' catalog titles staged from the authorized feed.');
    }

    public function stage(Request $r,CatalogSnapshot $snapshot,DraftImporter $importer)
    {
        $d=$r->validate(['provider'=>['required',Rule::in(array_keys(CatalogSnapshot::PROVIDERS))],
            'snapshot'=>['required','string','max:2000000'],'authorized'=>['accepted']]);
        $titles=$snapshot->parse($d['snapshot']);
        $importer->stage($d['provider'],$titles,$r->user()->id);
        return redirect()->route('admin.importer.index',['provider'=>$d['provider']])->with('success',count($titles).' catalog titles staged. Review before importing.');
    }

    public function review(Request $r,ImportCatalog $catalog,DraftImporter $importer)
    {
        if(!isset(CatalogSnapshot::PROVIDERS[$catalog->provider])) return redirect()->route('admin.importer.index')->with('success','This source is retired. Existing anime and episodes remain available in the library.');
        $animes=Anime::orderBy('title')->get(['id','title']);
        $target=$catalog->anime;
        if(!$target && $r->filled('anime_id')) {
            $r->validate(['anime_id'=>['integer','exists:animes,id']]);
            $target=Anime::findOrFail($r->integer('anime_id'));
        }
        $r->validate(['mapping'=>['sometimes','array','max:50'],'mapping.*'=>['array:season,offset']]);
        try {
            $mapping=NumberMapping::resolve($catalog,$r->input('mapping',[]));
            $rows=$importer->comparison($catalog,$target,$mapping);
        } catch(ValidationException $e) {
            return redirect()->route('admin.importer.index',['provider'=>$catalog->provider])->withErrors($e->errors());
        }
        $digest=DraftImporter::digest($catalog);
        $summary=collect($rows)->countBy('status');
        $suggestions=$catalog->anime?[]:(new AnimeMatcher())->suggestions($catalog->payload);
        $mediaJob=null;$mediaEnabled=false;$mediaEligible=0;$mediaStates=[];
        if(str_starts_with($catalog->external_key,'web:')) {
            $mediaEnabled=\App\Services\Importer\WebsiteDiscovery::mediaPermitted($catalog->provider);
            $mediaEligible=count(app(\App\Services\Importer\WebsiteMediaScanner::class)->eligible($catalog));
            $mediaJob=\Illuminate\Support\Facades\DB::table('import_website_media_scans')->where('catalog_id',$catalog->id)->first();
            if($mediaJob) {
                foreach(json_decode($mediaJob->items,true,32,JSON_THROW_ON_ERROR) as $index=>$item)
                    $mediaStates[$item['season'].':'.$item['number']]=$index<$mediaJob->processed?'Checked':($mediaJob->status==='pending'?'Queued':'Not checked');
            }
        }
        return view('admin.importer.review',compact('catalog','animes','target','rows','digest','summary','mapping','suggestions','mediaJob','mediaEnabled','mediaEligible','mediaStates'));
    }

    public function queue(Request $r,ImportCatalog $catalog,DraftImporter $importer)
    {
        $d=$r->validate([
            'target'=>['required','string','max:30'],
            'digest'=>['required','string','size:64'],
            'episodes'=>['nullable','array','max:3000'],
            'episodes.*'=>['string','regex:/^\d{1,3}:\d{1,6}$/D','distinct'],
            'all'=>['nullable','boolean'],
            'authorize_sources'=>['nullable','boolean'],
            'mapping'=>['sometimes','array','max:50'],
            'mapping.*'=>['array:season,offset'],
            'metadata_authorized'=>['nullable','boolean'],
            'append_sources'=>['nullable','boolean'],
            'metadata_only'=>['nullable','boolean'],
            'selection_mode'=>['nullable',Rule::in(['manual','range','latest'])],
            'range_season'=>['nullable','integer','between:1,999'],
            'range_from'=>['nullable','integer','between:1,100000'],
            'range_to'=>['nullable','integer','between:1,100000'],
            'numbering_confirmed'=>['accepted'],
        ]);
        if($r->boolean('authorize_sources') && str_starts_with($catalog->external_key,'web:') && \Illuminate\Support\Facades\DB::table('import_website_media_scans')->where('catalog_id',$catalog->id)->where('status','pending')->exists()) throw ValidationException::withMessages(['authorize_sources'=>'Finish or cancel the video source scan before importing playback sources.']);
        $create=$d['target']==='new';
        if(!$create && (!ctype_digit($d['target']) || !Anime::whereKey($d['target'])->exists()))
            throw ValidationException::withMessages(['target'=>'Select a valid destination anime.']);
        [$selection,$all]=$r->boolean('metadata_only')?[[],false]:EpisodeSelection::resolve($catalog->payload,$d);
        $batch=$importer->queue($catalog,$create?null:(int)$d['target'],$create,$selection,
            $all,$r->boolean('authorize_sources'),$r->user()->id,$d['digest'],$d['mapping']??[],$r->boolean('metadata_authorized'),$r->boolean('append_sources'),$r->boolean('metadata_only'));
        return redirect()->route('admin.importer.batch',$batch)->with('success',$batch->total?'Draft import queued. The scheduler will process it in small batches.':'Anime and seasons created as drafts.');
    }

    public function batch(ImportBatch $batch)
    {
        $batch->load('anime','catalog');
        $items=$batch->items()->orderBy('id')->paginate(50);
        return view('admin.importer.batch',compact('batch','items'));
    }

    public function status(Request $r,ImportBatch $batch,DraftImporter $importer)
    {
        $d=$r->validate(['action'=>['required',Rule::in(['cancel','resume','retry'])]]);
        $importer->changeStatus($batch,$d['action']);
        return redirect()->route('admin.importer.batch',$batch)->with('success','Import status updated.');
    }
}
