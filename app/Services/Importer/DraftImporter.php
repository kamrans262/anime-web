<?php
namespace App\Services\Importer;

use App\Models\{Anime,ImportCatalog,ImportBatch,ImportBatchItem,Episode,Studio,Genre};
use App\Services\Catalog\VideoProvider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class DraftImporter
{
    public function stage(string $provider, array $titles, ?int $userId): void
    {
        if(!isset(CatalogSnapshot::PROVIDERS[$provider])) throw ValidationException::withMessages(['provider'=>'This source is retired.']);
        DB::transaction(function() use($provider,$titles,$userId){
            foreach($titles as $title) {
                $record=ImportCatalog::firstOrNew(['provider'=>$provider,'external_key'=>$title['key']]);
                $record->fill(['title'=>$title['title'],'payload'=>$title,'submitted_by'=>$userId])->save();
            }
        });
    }

    public static function digest(ImportCatalog $catalog): string
    {
        return hash('sha256',json_encode(self::canonical([$catalog->payload,$catalog->number_mapping]),JSON_THROW_ON_ERROR));
    }

    private static function canonical(mixed $value): mixed
    {
        if(!is_array($value)) return $value;
        if(!array_is_list($value)) ksort($value);
        return array_map(self::canonical(...),$value);
    }

    public function comparison(ImportCatalog $catalog, ?Anime $anime, array $input=[]): array
    {
        $mapping=NumberMapping::resolve($catalog,$input);
        $existing=$anime?->seasons()->with(['episodes'=>fn($q)=>$q->select('id','season_id','number','is_published','published_at')
            ->withExists(['sources as has_approved_source'=>fn($s)=>$s->where('rights_confirmed',true)])])->get()->keyBy('number') ?? collect();
        $rows=[];
        foreach($catalog->payload['seasons'] as $season) {
            $local=$existing->get($mapping[$season['number']]['season']);
            $numbers=$local ? $local->episodes->keyBy('number') : collect();
            foreach($season['episodes'] as $episode) {
                $dest=NumberMapping::destination($mapping,$season['number'],$episode['number']);
                $record=$numbers->get($dest['number']);
                $isPublic=$record && $anime?->is_published && $local?->is_published && $record->is_published &&
                    $record->published_at && $record->published_at->lte(now()) && $record->has_approved_source;
                $rows[]=['season'=>$season['number'],'number'=>$episode['number'],'kind'=>$episode['kind'],'destination_season'=>$dest['season'],'destination_number'=>$dest['number'],'episode_id'=>$record?->id,
                    'status'=>$episode['kind']!=='full'?'excluded':(!$anime?'unmapped':($record?($isPublic?'exists':'draft'):'missing')),
                    'title'=>$episode['title']??null,'description'=>$episode['description']??null,'thumbnail_url'=>$episode['thumbnail_url']??null,'release_date'=>$episode['release_date']??null,'sources'=>$episode['sources']];
            }
        }
        return $rows;
    }

    public function queue(ImportCatalog $catalog, ?int $animeId, bool $create, array $selection, bool $all, bool $sources, int $userId, string $digest, array $input=[], bool $assets=false, bool $append=false, bool $metadataOnly=false): ImportBatch
    {
        return DB::transaction(function() use($catalog,$animeId,$create,$selection,$all,$sources,$userId,$digest,$input,$assets,$append,$metadataOnly) {
            $catalog=ImportCatalog::whereKey($catalog->id)->lockForUpdate()->firstOrFail();
            if(!isset(CatalogSnapshot::PROVIDERS[$catalog->provider])) throw ValidationException::withMessages(['provider'=>'This source is retired.']);
            if(!hash_equals(self::digest($catalog),$digest)) throw ValidationException::withMessages(['episodes'=>'The snapshot changed. Reload the review before importing.']);
            if($create && ($catalog->anime_id || $animeId)) throw ValidationException::withMessages(['anime_id'=>'This catalog is mapped or an existing anime was selected.']);
            if(!$create && !$animeId) throw ValidationException::withMessages(['anime_id'=>'Choose an existing anime or explicitly create a new one.']);
            if($catalog->anime_id && (int)$catalog->anime_id!==$animeId) throw ValidationException::withMessages(['anime_id'=>'This catalog is mapped to another anime.']);
            $payload=$catalog->payload;
            $mapping=NumberMapping::resolve($catalog,$input);
            if($append && !$sources) throw ValidationException::withMessages(['authorize_sources'=>'Confirm source permission before appending.']);
            if($metadataOnly && (!$create || $append)) throw ValidationException::withMessages(['target'=>'Metadata-only import requires a new anime.']);
            $chosen=[];
            foreach($payload['seasons'] as $season) foreach($season['episodes'] as $episode) {
                if($episode['kind']==='full' && ($all || in_array($season['number'].':'.$episode['number'],$selection,true))) {
                    $dest=NumberMapping::destination($mapping,$season['number'],$episode['number']);
                    $episode['external_season']=$season['number']; $episode['external_number']=$episode['number'];
                    $episode['number']=$dest['number']; $chosen[$dest['season']][]=$episode;
                }
            }
            if($sources && str_starts_with($catalog->external_key,'web:') && !WebsiteDiscovery::mediaPermitted($catalog->provider)) {
                foreach($chosen as $episodes) foreach($episodes as $episode) if(!empty($episode['sources']))
                    throw ValidationException::withMessages(['authorize_sources'=>'Website media discovery permission is disabled; review approved sources separately.']);
            }
            if(!$chosen && !$metadataOnly) throw ValidationException::withMessages(['episodes'=>'Select at least one full episode.']);
            if($metadataOnly) $chosen=[];
            if($create) {
                $sourceSlug=str_starts_with($catalog->external_key,'web:')?substr($catalog->external_key,4):'';
                $base=preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$sourceSlug)&&strlen($sourceSlug)<=151?$sourceSlug:Str::limit(Str::slug($payload['title']) ?: 'donghua',180,'');
                $slug=$base; $i=2;
                // Existing slug or exact title is a mapping conflict, not a new anime.
                if(Anime::where('slug',$base)->orWhere('title',$payload['title'])->exists() || (new AnimeMatcher())->suggestions($payload))
                    throw ValidationException::withMessages(['anime_id'=>'A matching or potentially duplicate anime already exists; review and select it instead.']);
                while(Anime::where('slug',$slug)->exists()) $slug=$base.'-'.$i++;
                $anime=Anime::create(['title'=>$payload['title'],'slug'=>$slug,'original_title'=>$payload['original_title']??null,
                    'aliases'=>$payload['aliases']??null,'release_year'=>$payload['year']??null,'type'=>$payload['type'],
                    'status'=>$payload['status'],'is_published'=>false]);
                if($assets) $this->applyMetadata($anime,$payload);
            } else $anime=Anime::whereKey($animeId)->lockForUpdate()->firstOrFail();
            $catalog->anime_id=$anime->id; $catalog->number_mapping=$mapping; $catalog->save();
            $batch=ImportBatch::create(['catalog_id'=>$catalog->id,'anime_id'=>$anime->id,'created_by'=>$userId,
                'total'=>array_sum(array_map('count',$chosen)),'status'=>$metadataOnly?'completed':'pending','sources_authorized'=>$sources,'append_sources'=>$append]);
            if($metadataOnly) foreach($mapping as $m) $chosen[$m['season']]=[];
            foreach($chosen as $number=>$episodes) {
                $attributes=['title'=>'Season '.$number,'status'=>$payload['status'],'is_published'=>false];
                if($assets) {
                    $originals=array_values(array_filter($payload['seasons'],fn($s)=>$mapping[$s['number']]['season']===$number));
                    if(count($originals)===1) foreach(['title','description','poster_url','banner_url'] as $key)
                        if(!empty($originals[0][$key])) $attributes[$key]=$originals[0][$key];
                }
                $season=$anime->seasons()->firstOrCreate(['number'=>$number],$attributes);
                foreach($episodes as $episode) {
                    if(!$sources) $episode['sources']=[];
                    if(!$assets) unset($episode['description'],$episode['thumbnail_url']);
                    $batch->items()->create(['season_id'=>$season->id,'number'=>$episode['number'],'payload'=>$episode,'status'=>'pending']);
                }
            }
            return $batch;
        },3);
    }

    private function applyMetadata(Anime $anime,array $payload): void
    {
        foreach(['description','poster_url'] as $key) if(!empty($payload[$key])) $anime->{$key}=$key==='description'?\App\Services\Catalog\GenreNames::cleanDescription($payload[$key]):$payload[$key];
        if(!empty($payload['studio'])) $anime->studio_id=$this->taxonomy(Studio::class,$payload['studio']);
        $anime->save();
        $ids=[];
        foreach(\App\Services\Catalog\GenreNames::clean($payload['genres']??[]) as $genre) $ids[]=$this->taxonomy(Genre::class,$genre);
        $anime->genres()->syncWithoutDetaching($ids);
    }

    private function taxonomy(string $model,string $name): int
    {
        $existing=$model::where('name',$name)->first();
        if($existing) return $existing->id;
        $base=Str::limit(Str::slug($name) ?: 'tag',180,'');
        $slug=$base; $n=2;
        while($model::where('slug',$slug)->exists()) $slug=$base.'-'.$n++;
        return $model::firstOrCreate(['name'=>$name],['slug'=>$slug])->id;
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
                $error=null;
                try {
                    DB::transaction(function()use($batch,$item,&$status){
                        $season=$batch->anime->seasons()->whereKey($item->season_id)->lockForUpdate()->firstOrFail();
                        $existing=$season->episodes()->where('number',$item->number)->lockForUpdate()->first();
                        $data=$item->payload;
                        if($data['kind']!=='full') return;
                        if($batch->sources_authorized && !empty($data['sources']) && str_starts_with($batch->catalog->external_key,'web:') &&
                            !WebsiteDiscovery::mediaPermitted($batch->catalog->provider)) throw new \RuntimeException('Website media permission disabled.');
                        if($existing && !$batch->append_sources) return;
                        $episode=$existing??$season->episodes()->create(['number'=>$item->number,'title'=>$data['title']??null,
                            'description'=>$data['description']??null,'thumbnail_url'=>$data['thumbnail_url']??null,'is_published'=>false]);
                        $old=$episode->sources()->get();
                        $urls=$old->map(fn($source)=>VideoProvider::identity($source->source_url)??$source->source_url)->all();
                        $position=$old->isEmpty()?0:((int)$old->max('position')+1);
                        $added=0;
                        if($batch->sources_authorized) foreach($data['sources'] as $source) {
                            $normalized=VideoProvider::normalize($source['url']);
                            if(!$normalized) throw new \RuntimeException('Unsupported source');
                            $key=VideoProvider::identity($normalized['embed_url']);
                            if(in_array($key,$urls,true)) continue;
                            if(count($urls)>=VideoProvider::MAX_SOURCES) throw new \RuntimeException('Source limit reached; review selected sources.');
                            $episode->sources()->create(['provider'=>$normalized['provider'],'source_url'=>$normalized['embed_url'],
                                'language'=>$source['language'],'quality'=>$source['quality'],'rights_confirmed'=>true,'position'=>$position++]);
                            $urls[]=$key; $added++;
                        }
                        $status=$existing?($added?'updated':'skipped'):'created';
                    });
                } catch (\Throwable $e) {
                    // Roll back the inner transaction. Never expose source URLs or exception details.
                    $status='failed';
                    $error=$e instanceof \RuntimeException && $e->getMessage()==='Source limit reached; review selected sources.'?$e->getMessage():'Import failed; review inputs and retry.';
                }
                $item->update(['status'=>$status,'error'=>$error]);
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
