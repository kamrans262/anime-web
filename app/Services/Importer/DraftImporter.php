<?php
namespace App\Services\Importer;

use App\Models\{Anime,ImportCatalog,ImportBatch,ImportBatchItem,Episode};
use App\Services\Catalog\VideoProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class DraftImporter
{
    public function stage(string $provider, array $titles, ?int $userId): void
    {
        DB::transaction(function() use($provider,$titles,$userId){
            foreach($titles as $title) {
                $record=ImportCatalog::firstOrNew(['provider'=>$provider,'external_key'=>$title['key']]);
                $record->fill(['title'=>$title['title'],'payload'=>$title,'submitted_by'=>$userId])->save();
            }
        });
    }

    public static function digest(ImportCatalog $catalog): string
    {
        return hash('sha256',json_encode($catalog->payload,JSON_THROW_ON_ERROR));
    }

    public function comparison(ImportCatalog $catalog, ?Anime $anime): array
    {
        $existing=$anime?->seasons()->with(['episodes'=>fn($q)=>$q->select('id','season_id','number','is_published','published_at')
            ->withExists(['sources as has_approved_source'=>fn($s)=>$s->where('rights_confirmed',true)])])->get()->keyBy('number') ?? collect();
        $rows=[];
        foreach($catalog->payload['seasons'] as $season) {
            $local=$existing->get($season['number']);
            $numbers=$local ? $local->episodes->keyBy('number') : collect();
            foreach($season['episodes'] as $episode) {
                $record=$numbers->get($episode['number']);
                $isPublic=$record && $anime?->is_published && $local?->is_published && $record->is_published &&
                    $record->published_at && $record->published_at->lte(now()) && $record->has_approved_source;
                $rows[]=['season'=>$season['number'],'number'=>$episode['number'],'kind'=>$episode['kind'],
                    'status'=>$episode['kind']!=='full'?'excluded':(!$anime?'unmapped':($record?($isPublic?'exists':'draft'):'missing')),
                    'title'=>$episode['title']??null,'release_date'=>$episode['release_date']??null,'sources'=>$episode['sources']];
            }
        }
        return $rows;
    }

    public function queue(ImportCatalog $catalog, ?int $animeId, bool $create, array $selection, bool $all, bool $sources, int $userId, string $digest): ImportBatch
    {
        return DB::transaction(function() use($catalog,$animeId,$create,$selection,$all,$sources,$userId,$digest) {
            $catalog=ImportCatalog::whereKey($catalog->id)->lockForUpdate()->firstOrFail();
            if(!hash_equals(self::digest($catalog),$digest)) throw ValidationException::withMessages(['episodes'=>'The snapshot changed. Reload the review before importing.']);
            if($create && ($catalog->anime_id || $animeId)) throw ValidationException::withMessages(['anime_id'=>'This catalog is mapped or an existing anime was selected.']);
            if(!$create && !$animeId) throw ValidationException::withMessages(['anime_id'=>'Choose an existing anime or explicitly create a new one.']);
            if($catalog->anime_id && (int)$catalog->anime_id!==$animeId) throw ValidationException::withMessages(['anime_id'=>'This catalog is mapped to another anime.']);
            $payload=$catalog->payload;
            $chosen=[];
            foreach($payload['seasons'] as $season) foreach($season['episodes'] as $episode) {
                if($episode['kind']==='full' && ($all || in_array($season['number'].':'.$episode['number'],$selection,true))) {
                    $chosen[$season['number']][]=$episode;
                }
            }
            if(!$chosen) throw ValidationException::withMessages(['episodes'=>'Select at least one full episode.']);
            if($create) {
                $base=Str::limit(Str::slug($payload['title']) ?: 'donghua',180,'');
                $slug=$base; $i=2;
                // Existing slug or exact title is a mapping conflict, not a new anime.
                if(Anime::where('slug',$base)->orWhere('title',$payload['title'])->exists())
                    throw ValidationException::withMessages(['anime_id'=>'A matching anime already exists; select it instead.']);
                while(Anime::where('slug',$slug)->exists()) $slug=$base.'-'.$i++;
                $anime=Anime::create(['title'=>$payload['title'],'slug'=>$slug,'original_title'=>$payload['original_title']??null,
                    'aliases'=>$payload['aliases']??null,'release_year'=>$payload['year']??null,'type'=>$payload['type'],
                    'status'=>$payload['status'],'is_published'=>false]);
            } else $anime=Anime::whereKey($animeId)->lockForUpdate()->firstOrFail();
            $catalog->anime_id=$anime->id; $catalog->save();
            $batch=ImportBatch::create(['catalog_id'=>$catalog->id,'anime_id'=>$anime->id,'created_by'=>$userId,
                'total'=>array_sum(array_map('count',$chosen)),'status'=>'pending','sources_authorized'=>$sources]);
            foreach($chosen as $number=>$episodes) {
                $season=$anime->seasons()->firstOrCreate(['number'=>$number],['title'=>'Season '.$number,'status'=>$payload['status'],'is_published'=>false]);
                foreach($episodes as $episode) {
                    if(!$sources) $episode['sources']=[];
                    $batch->items()->create(['season_id'=>$season->id,'number'=>$episode['number'],'payload'=>$episode,'status'=>'pending']);
                }
            }
            return $batch;
        },3);
    }

    public function changeStatus(ImportBatch $batch,string $action): void
    {
        DB::transaction(function()use($batch,$action){
            $batch=ImportBatch::whereKey($batch->id)->lockForUpdate()->firstOrFail();
            if($action==='cancel' && in_array($batch->status,['pending','running'],true)) {
                $batch->update(['status'=>'cancelled']);
            } elseif($action==='resume' && $batch->status==='cancelled') {
                $batch->update(['status'=>'pending']);
            } elseif($action==='retry' && in_array($batch->status,['completed_with_errors','cancelled'],true) && $batch->failed>0) {
                $n=$batch->items()->where('status','failed')->update(['status'=>'pending','error'=>null]);
                $batch->processed-=$n; $batch->failed-=$n; $batch->status='pending'; $batch->save();
            }
        },3);
    }

    /** One short transaction per item, so interruption never leaves a half-written episode. */
    public function process(int $limit=15): int
    {
        $done=0;
        for($i=0;$i<$limit;$i++) {
            $processed=DB::transaction(function(){
                $batch=ImportBatch::whereIn('status',['pending','running'])->orderBy('id')->lockForUpdate()->first();
                if(!$batch) return false;
                $item=$batch->items()->where('status','pending')->orderBy('id')->lockForUpdate()->first();
                if(!$item) { $batch->update(['status'=>$batch->failed?'completed_with_errors':'completed']); return true; }
                $batch->status='running';
                $status='skipped';
                try {
                    DB::transaction(function()use($batch,$item,&$status){
                        $season=$batch->anime->seasons()->whereKey($item->season_id)->lockForUpdate()->firstOrFail();
                        if($season->episodes()->where('number',$item->number)->exists()) return;
                        $data=$item->payload;
                        if($data['kind']!=='full') return;
                        $episode=$season->episodes()->create(['number'=>$item->number,'title'=>$data['title']??null,'is_published'=>false]);
                        if($batch->sources_authorized) foreach($data['sources'] as $position=>$source) {
                            $normalized=VideoProvider::normalize($source['url']);
                            if(!$normalized) throw new \RuntimeException('Unsupported source');
                            $episode->sources()->create(['provider'=>$normalized['provider'],'source_url'=>$normalized['embed_url'],
                                'language'=>$source['language'],'quality'=>$source['quality'],'rights_confirmed'=>true,'position'=>$position]);
                        }
                        $status='created';
                    });
                } catch (\Throwable $e) {
                    // Roll back the inner transaction. Never expose source URLs or exception details.
                    $status='failed';
                }
                $item->update(['status'=>$status,'error'=>$status==='failed'?'Import failed; review inputs and retry.':null]);
                $batch->processed++;
                $batch->{$status}++;
                if($batch->processed >= $batch->total) $batch->status=$batch->failed?'completed_with_errors':'completed';
                $batch->save();
                return true;
            },3);
            if(!$processed) break;
            $done++;
        }
        return $done;
    }
}
