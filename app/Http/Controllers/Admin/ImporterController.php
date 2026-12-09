<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Anime,ImportCatalog,ImportBatch,ImportScan};
use App\Services\Importer\{CatalogSnapshot,DraftImporter,FeedScanner,NumberMapping};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ImporterController extends Controller
{
    public function index(Request $request,FeedScanner $scanner,DraftImporter $importer)
    {
        $providers=CatalogSnapshot::PROVIDERS;
        $provider=$request->query('provider','donghuastream');
        abort_unless(is_string($provider)&&isset($providers[$provider]),404);
        $q=$request->query('q','');
        $q=is_string($q)?mb_substr(trim($q),0,100):'';
        $catalogs=ImportCatalog::where('provider',$provider)->with('anime')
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
        $feedEnabled=$scanner->enabled($provider);
        $scans=ImportScan::where('provider',$provider)->latest('id')->limit(10)->get();
        return view('admin.importer.index',compact('providers','provider','q','catalogs','batches','feedEnabled','scans','comparisons'));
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
        return view('admin.importer.review',compact('catalog','animes','target','rows','digest','summary','mapping'));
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
            'numbering_confirmed'=>['accepted'],
        ]);
        $create=$d['target']==='new';
        if(!$create && (!ctype_digit($d['target']) || !Anime::whereKey($d['target'])->exists()))
            throw ValidationException::withMessages(['target'=>'Select a valid destination anime.']);
        $batch=$importer->queue($catalog,$create?null:(int)$d['target'],$create,$d['episodes']??[],
            $r->boolean('all'),$r->boolean('authorize_sources'),$r->user()->id,$d['digest'],$d['mapping']??[],$r->boolean('metadata_authorized'),$r->boolean('append_sources'),$r->boolean('metadata_only'));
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
