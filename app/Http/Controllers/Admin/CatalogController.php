<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Anime,Season,Episode,Genre,Studio};
use App\Services\Catalog\{Media,PreparedPoster,VideoProvider};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CatalogController extends Controller
{
    public function index(Request $request)
    {
        $q=trim(is_string($request->query('q'))?$request->query('q'):'');
        $animes=Anime::with('studio')->withCount('seasons')->when($q!=='',fn($b)=>$b->where('title','like','%'.Str::limit($q,100,'').'%'))->latest('id')->paginate(20)->withQueryString();
        return view('admin.catalog.index',compact('animes','q'));
    }
    public function allEpisodes(Request $r)
    {
        $d=$r->validate(['anime_id'=>['nullable','integer','exists:animes,id']]);
        $selectedAnime=isset($d['anime_id'])?Anime::findOrFail($d['anime_id']):null;
        $animes=Anime::whereHas('seasons.episodes')->orderBy('title')->get(['id','title']);
        $episodes=Episode::with('season.anime')->withCount('sources')
            ->when($selectedAnime,fn($q)=>$q->whereHas('season',fn($s)=>$s->where('anime_id',$selectedAnime->id)))
            ->latest('id')->paginate(25)->withQueryString();
        return view('admin.catalog.episodes',compact('episodes','animes','selectedAnime'));
    }

    public function bulkEpisodes(Request $r)
    {
        $d=$r->validate([
            'action'=>['required',Rule::in(['publish','unpublish'])],
            'scope'=>['nullable',Rule::in(['anime'])],
            'anime_id'=>['required_if:scope,anime','nullable','integer','exists:animes,id'],
            'episodes'=>['required_unless:scope,anime','array','min:1','max:100','prohibited_if:scope,anime'],
            'episodes.*'=>['required','integer','distinct','exists:episodes,id'],
            'season_id'=>['nullable','integer','exists:seasons,id','prohibited_if:scope,anime'],
            'page'=>['nullable','integer','min:1','max:100000'],
        ]);
        $allAnime=($d['scope']??null)==='anime';
        if($allAnime&&$d['action']!=='publish')throw ValidationException::withMessages(['action'=>'Use Publish all episodes for this anime.']);
        $anime=isset($d['anime_id'])?Anime::findOrFail($d['anime_id']):null;
        $season=isset($d['season_id'])?Season::with('anime')->findOrFail($d['season_id']):null;
        $publish=$d['action']==='publish';
        [$changed,$unchanged,$skipped,$seasonsPublished]=DB::transaction(function()use($d,$season,$anime,$allAnime,$publish){
            $query=Episode::query()->when(!$allAnime,fn($q)=>$q->whereIn('id',$d['episodes']))
                ->when($season,fn($q)=>$q->where('season_id',$season->id))
                ->when($anime,fn($q)=>$q->whereHas('season',fn($s)=>$s->where('anime_id',$anime->id)));
            // Bound the operation to the matching episodes present when it starts.
            $maxId=(clone $query)->max('episodes.id');
            if(!$allAnime&&(clone $query)->count()!==count($d['episodes']))throw ValidationException::withMessages(['episodes'=>'The selected episodes no longer match this list. Refresh and try again.']);
            $changed=0;$unchanged=0;$skipped=0;$seasonsPublished=0;$parents=[];
            if($maxId!==null)$query->where('episodes.id','<=',$maxId)->with(['season.anime','sources'])->lockForUpdate()->chunkById(100,function($rows)use($publish,&$changed,&$unchanged,&$skipped,&$seasonsPublished,&$parents){
                foreach($rows as $episode){
                    if($publish){
                        if(!$episode->season->anime->is_published||!$episode->sources->contains(fn($source)=>$source->rights_confirmed&&VideoProvider::normalize($source->source_url)!==null)){
                            $skipped++;continue;
                        }
                        $parent=$parents[$episode->season_id]??=Season::whereKey($episode->season_id)->lockForUpdate()->firstOrFail();
                        if(!$parent->is_published){
                            $description=trim($parent->description?:$episode->season->anime->description??'');
                            if($description===''){$skipped++;continue;}
                            $parent->update(['description'=>$description,'is_published'=>true]);
                            $seasonsPublished++;
                        }
                        if($episode->is_published&&$episode->published_at){$unchanged++;continue;}
                        $episode->update(['is_published'=>true,'published_at'=>$episode->published_at??now()]);
                    }else{
                        if(!$episode->is_published){$unchanged++;continue;}
                        $episode->update(['is_published'=>false]);
                    }
                    $changed++;
                }
            });
            return [$changed,$unchanged,$skipped,$seasonsPublished];
        },3);
        $message=($allAnime?$anime->title.': ':'').$changed.' episode(s) '.($publish?'published or scheduled':'unpublished').'. '.$unchanged.' already in the requested state.';
        if($seasonsPublished)$message.=' '.$seasonsPublished.' required season(s) published.';
        if($skipped)$message.=' '.$skipped.' skipped: publish the anime first, provide a season or anime synopsis, and ensure at least one authorized supported video source.';
        $params=['page'=>$allAnime?1:($d['page']??1)];
        if($anime)$params['anime_id']=$anime->id;
        return ($season?redirect()->route('admin.season.show',[$season->anime,$season]+$params):redirect()->route('admin.episodes.index',$params))->with('success',$message);
    }

    public function animeForm(?Anime $anime=null)
    {
        return view('admin.catalog.anime',['anime'=>$anime,'studios'=>Studio::orderBy('name')->pluck('name'),'genres'=>Genre::orderBy('name')->pluck('name')]);
    }
    private function seoRules(): array { return ['seo_title'=>['nullable','string','max:160'],'seo_description'=>['nullable','string','max:320']]; }
    private function slug(string $name,string $model): string
    {
        $base=Str::limit(Str::slug($name) ?: 'donghua',180,''); $slug=$base; $n=2;
        while ($model::where('slug',$slug)->exists()) $slug=$base.'-'.$n++;
        return $slug;
    }
    public function saveAnime(Request $r,?Anime $anime=null)
    {
        $d=$r->validate([
            'slug'=>['nullable','string','max:180','regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',Rule::unique('animes','slug')->ignore($anime?->id)],
            'title'=>['required','string','max:200'],'original_title'=>['nullable','string','max:255'],'aliases'=>['nullable','string','max:3000'],
            'description'=>['nullable','string','max:20000',Rule::requiredIf($r->boolean('is_published'))],
            'type'=>['required',Rule::in(['series','movie'])],'status'=>['required',Rule::in(['upcoming','ongoing','completed'])],
            'release_year'=>['nullable','integer','min:1900','max:2100'],'studio'=>['nullable','string','max:180'],'genres'=>['nullable','string','max:1000'],
            'is_published'=>['nullable','boolean'],...Media::rules('poster_url'),...$this->seoRules(),
            'poster_token'=>['nullable','string','size:48','alpha_num'],
            'poster_reuse_confirmed'=>['sometimes','accepted'],
            'catalog_details'=>['nullable','array:scope,season_number,format,release_date,country,language,subtitles,network,duration_minutes,episode_count,poster_alt'],
            'catalog_details.poster_alt'=>['nullable','string','max:200'],
            'catalog_details.scope'=>['nullable',Rule::in(['series','season'])],
            'catalog_details.season_number'=>['nullable','integer','between:1,999','required_if:catalog_details.scope,season'],
            'catalog_details.format'=>['nullable','string','max:50'],
            'catalog_details.release_date'=>['nullable','date_format:Y-m-d','after_or_equal:1900-01-01','before_or_equal:2100-12-31'],
            'catalog_details.country'=>['nullable','string','max:100'],
            'catalog_details.language'=>['nullable','string','max:100'],
            'catalog_details.subtitles'=>['nullable','string','max:100'],
            'catalog_details.network'=>['nullable','string','max:255'],
            'catalog_details.duration_minutes'=>['nullable','integer','between:1,999'],
            'catalog_details.episode_count'=>['nullable','integer','between:1,100000']
        ]);
        foreach(['description','seo_description'] as $key)if(isset($d[$key]))$d[$key]=\App\Services\Catalog\GenreNames::cleanDescription($d[$key]);
        $token=$d['poster_token']??null;
        $name=$d['title'].(!empty($d['release_year'])?'-'.$d['release_year']:'').'-poster';
        if($token && !$r->hasFile('poster_url_file')){
            if(!$r->boolean('poster_reuse_confirmed'))throw ValidationException::withMessages(['poster_token'=>'Confirm permission to use this poster.']);
            $d['poster_url']=Media::savePosterBytes(PreparedPoster::read($r->user()->id,$token),$name);
        }else $d['poster_url']=Media::save($r,'poster_url',$name);
        $d['is_published']=$r->boolean('is_published');
        if ($d['is_published'] && !$d['poster_url']) throw ValidationException::withMessages(['poster_url'=>'Add a poster before publishing.']);
        $anime=DB::transaction(function()use($d,$anime){
            $studio=trim($d['studio']??'');
            $d['studio_id']=$studio!=='' ? Studio::firstOrCreate(['name'=>$studio],['slug'=>$this->slug($studio,Studio::class)])->id : null;
            $ids=[];
            foreach(\App\Services\Catalog\GenreNames::clean(explode(',',$d['genres']??'')) as $genre) {
                if (mb_strlen($genre)>100) throw ValidationException::withMessages(['genres'=>'Each genre must be 100 characters or less.']);
                $ids[]=Genre::firstOrCreate(['name'=>$genre],['slug'=>$this->slug($genre,Genre::class)])->id;
            }
            $record=$anime ?? new Anime();
            if (!$record->exists) $record->slug=$d['slug']??$this->slug($d['title'],Anime::class);
            unset($d['slug']);
            $record->fill(collect($d)->only($record->getFillable())->all())->save();
            $record->genres()->sync($ids);
            return $record;
        });
        if($token)PreparedPoster::forget($r->user()->id,$token);
        return redirect()->route('admin.anime.show',$anime)->with('success','Anime saved.');
    }
    public function show(Anime $anime)
    {
        $anime->load(['studio','genres','seasons'=>fn($s)=>$s->withCount('episodes')]);
        return view('admin.catalog.show',compact('anime'));
    }
    public function seasonForm(Anime $anime,?Season $season=null)
    {
        if($season) abort_unless($season->anime_id===$anime->id,404);
        return view('admin.catalog.season',compact('anime','season'));
    }
    public function saveSeason(Request $r,Anime $anime,?Season $season=null)
    {
        if($season) abort_unless($season->anime_id===$anime->id,404);
        $number=Rule::unique('seasons','number')->where('anime_id',$anime->id);
        if($season) $number->ignore($season->id);
        $d=$r->validate([
            'number'=>['required','integer','min:1','max:999',$number],'title'=>['required','string','max:200'],
            'description'=>['nullable','string','max:20000',Rule::requiredIf($r->boolean('is_published'))],
            'status'=>['required',Rule::in(['upcoming','ongoing','completed'])],
            'is_published'=>['nullable','boolean'],'is_featured'=>['nullable','boolean'],'featured_order'=>['nullable','integer','min:0','max:9999'],
            'release_day'=>['nullable','integer','between:1,7','required_with:release_time'],
            'release_time'=>['nullable','date_format:H:i','required_with:release_day'],
            'release_timezone'=>['nullable','timezone','required_with:release_day,release_time'],
            ...Media::rules('poster_url'),...Media::rules('banner_url'),...$this->seoRules()
        ]);
        if($season && (int)$d['number']!==$season->number) throw ValidationException::withMessages(['number'=>'Season numbers are permanent after creation.']);
        foreach(['poster_url','banner_url'] as $key) $d[$key]=Media::save($r,$key);
        foreach(['is_published','is_featured'] as $key) $d[$key]=$r->boolean($key);
        $d['featured_order']=$d['featured_order']??0;
        if($d['is_featured'] && (!$d['is_published'] || !$d['banner_url'])) throw ValidationException::withMessages(['is_featured'=>'Publish the season and add a banner before featuring it.']);
        $record=$season ?? $anime->seasons()->make();
        $record->fill(collect($d)->only($record->getFillable())->all())->save();
        return redirect()->route('admin.season.show',[$anime,$record])->with('success','Season saved.');
    }
    public function showSeason(Anime $anime,Season $season)
    {
        abort_unless($season->anime_id===$anime->id,404);
        $episodes=$season->episodes()->withCount('sources')->orderByDesc('number')->paginate(25);
        return view('admin.catalog.season-show',compact('anime','season','episodes'));
    }
    public function episodeForm(Anime $anime,Season $season,?Episode $episode=null)
    {
        abort_unless($season->anime_id===$anime->id && (!$episode || $episode->season_id===$season->id),404);
        $episode?->load('sources');
        $next=(int)$season->episodes()->max('number')+1;
        return view('admin.catalog.episode',compact('anime','season','episode','next'));
    }
    public function saveEpisode(Request $r,Anime $anime,Season $season,?Episode $episode=null)
    {
        abort_unless($season->anime_id===$anime->id && (!$episode || $episode->season_id===$season->id),404);
        $number=Rule::unique('episodes','number')->where('season_id',$season->id);
        if($episode) $number->ignore($episode->id);
        $d=$r->validate([
            'number'=>['required','integer','min:1','max:100000',$number],'title'=>['nullable','string','max:200'],
            'description'=>['nullable','string','max:20000'],'is_published'=>['nullable','boolean'],'published_at'=>['nullable','date_format:Y-m-d\TH:i'],
            'sources'=>['nullable','array','max:'.VideoProvider::MAX_SOURCES],'sources.*.url'=>['nullable','string','max:2048'],
            'sources.*.language'=>['nullable',Rule::in(['en','id','zh','other'])],'sources.*.quality'=>['nullable',Rule::in(['auto','480p','720p','1080p','4k'])],
            'sources.*.rights'=>['nullable','boolean'],'sources.*.uploaded_on'=>['nullable','date_format:Y-m-d','before_or_equal:today'],...Media::rules('thumbnail_url'),...$this->seoRules()
        ]);
        if($episode && (int)$d['number']!==$episode->number) throw ValidationException::withMessages(['number'=>'Episode numbers are permanent after creation.']);
        $sources=[];$seen=[];
        foreach($d['sources']??[] as $i=>$source){
            if(empty($source['url'])) continue;
            $normalized=VideoProvider::normalize($source['url']);
            if(!$normalized) throw ValidationException::withMessages(["sources.$i.url"=>'Use a supported HTTPS Dailymotion, YouTube or Rumble embed URL.']);
            if(empty($source['rights'])) throw ValidationException::withMessages(["sources.$i.rights"=>'Confirm you are authorized to use this video.']);
            $key=VideoProvider::identity($normalized['embed_url']);
            if(isset($seen[$key])) throw ValidationException::withMessages(["sources.$i.url"=>'This video is already listed for this episode.']);
            $seen[$key]=true;
            $sources[]=['provider'=>$normalized['provider'],'source_url'=>$normalized['embed_url'],'language'=>$source['language']??'en','quality'=>$source['quality']??'auto','rights_confirmed'=>true,'uploaded_on'=>$source['uploaded_on']??null,'position'=>count($sources)];
        }
        $d['is_published']=$r->boolean('is_published');
        if($d['is_published'] && !$sources) throw ValidationException::withMessages(['sources'=>'Add at least one authorized video before publishing.']);
        $d['published_at']=!empty($d['published_at']) ? \Illuminate\Support\Carbon::createFromFormat('Y-m-d\TH:i',$d['published_at'],'UTC') : ($d['is_published'] ? ($episode?->published_at ?? now()) : null);
        $d['thumbnail_url']=Media::save($r,'thumbnail_url');
        DB::transaction(function() use($d,$season,$episode,$sources){
            $record=$episode ? $season->episodes()->whereKey($episode->id)->lockForUpdate()->firstOrFail() : $season->episodes()->make();
            $record->fill(collect($d)->only($record->getFillable())->all())->save();
            // Keep identifiers for unchanged videos so open player tabs and health
            // checks do not break when metadata or server priority is edited.
            $existing=$record->sources()->get()->keyBy(fn($source)=>VideoProvider::identity($source->source_url)??$source->source_url);
            $keep=[];
            foreach($sources as $source) {
                $key=VideoProvider::identity($source['source_url']);
                $row=$existing->get($key);
                if($row) $row->update($source);
                else $row=$record->sources()->create($source);
                $keep[]=$row->id;
            }
            $record->sources()->whereNotIn('id',$keep)->delete();
        });
        return redirect()->route('admin.season.show',[$anime,$season])->with('success','Episode saved.');
    }
}
