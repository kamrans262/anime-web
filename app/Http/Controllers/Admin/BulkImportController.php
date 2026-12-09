<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Anime,ImportCatalog};
use App\Services\Importer\{AnimeMatcher,DraftImporter,NumberMapping};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BulkImportController extends Controller
{
    public function review(Request $r,AnimeMatcher $matcher)
    {
        $d=$r->validate(['ids'=>['required','array','min:1','max:5'],'ids.*'=>['required','integer','distinct','exists:import_catalogs,id']]);
        $catalogs=ImportCatalog::whereIn('id',$d['ids'])->with('anime')->orderBy('id')->get();
        $reviews=[];
        foreach($catalogs as $catalog) {
            $payload=$catalog->payload;
            $matches=$catalog->anime?[]:$matcher->suggestions($payload);
            $conflict=false;
            try { NumberMapping::resolve($catalog); } catch(ValidationException $e) { $conflict=true; }
            $full=0;
            foreach($payload['seasons'] as $season) foreach($season['episodes'] as $episode) if($episode['kind']==='full') $full++;
            $reviews[$catalog->id]=['digest'=>DraftImporter::digest($catalog),'matches'=>$matches,'full'=>$full,'conflict'=>$conflict];
        }
        return view('admin.importer.bulk',compact('catalogs','reviews'));
    }

    public function queue(Request $r,DraftImporter $importer)
    {
        $d=$r->validate([
            'items'=>['required','array','min:1','max:5'],
            'items.*'=>['required','array:id,digest,target'],
            'items.*.id'=>['required','integer','distinct','exists:import_catalogs,id'],
            'items.*.digest'=>['required','string','size:64'],
            'items.*.target'=>['required','string','max:30'],
            'numbering_confirmed'=>['accepted'],
        ]);
        $count=DB::transaction(function()use($d,$r,$importer){
            $count=0;$total=0;
            $items=collect($d['items'])->sortBy('id');
            foreach($items as $item) {
                if($item['target']==='skip') continue;
                $catalog=ImportCatalog::whereKey($item['id'])->lockForUpdate()->firstOrFail();
                $new=$item['target']==='new';
                // Existing titles need an already confirmed mapping; never guess one in a bulk job.
                if(($new && $catalog->anime_id)||(!$new && (!ctype_digit($item['target']) || (int)$item['target']!==(int)$catalog->anime_id)))
                    throw ValidationException::withMessages(['items'=>'Use the single-title review to confirm or correct existing anime mappings.']);
                $full=0;
                foreach($catalog->payload['seasons'] as $s) foreach($s['episodes'] as $e) if($e['kind']==='full') $full++;
                $total+=$full;
                if($total>1000) throw ValidationException::withMessages(['items'=>'A bulk request is limited to 1,000 full episodes. Select fewer anime.']);
                $importer->queue($catalog,$new?null:(int)$catalog->anime_id,$new,[],true,false,$r->user()->id,$item['digest'],[],false,false,$new&&$full===0);
                $count++;
            }
            if(!$count) throw ValidationException::withMessages(['items'=>'Select at least one anime to import.']);
            return $count;
        },3);
        return redirect()->route('admin.importer.index',['provider'=>'all'])->with('success',$count.' draft anime import jobs created. Review licensed assets and sources in individual anime imports.');
    }
}
