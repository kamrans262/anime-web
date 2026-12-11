<?php
namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\{Anime,Season,Episode,Genre};
use App\Services\Catalog\{Media,SeoDefaults,VideoProvider,PublicUrls};
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class CatalogController extends Controller
{
    private function animeData(Anime $a): array
    {
        return ['id'=>$a->id,'slug'=>$a->slug,'title'=>$a->title,'original_title'=>$a->original_title,'aliases'=>$a->aliases,
            'description'=>$a->description,'poster_url'=>Media::publicUrl($a->poster_url),'status'=>$a->status,'type'=>$a->type,
            'release_year'=>$a->release_year,'studio'=>$a->studio?->only(['id','name','slug']),
            'genres'=>$a->genres->map->only(['id','name','slug'])->values(),
            'web_url'=>PublicUrls::anime($a),'seo'=>SeoDefaults::metadata($a,$a->title,$a->description)];
    }
    private function seasonData(Season $s): array
    {
        return ['id'=>$s->id,'anime_id'=>$s->anime_id,'anime_slug'=>$s->anime->slug,'anime_title'=>$s->anime->title,
            'number'=>$s->number,'title'=>$s->title,'description'=>$s->description,'status'=>$s->status,
            'poster_url'=>Media::publicUrl($s->poster_url ?: $s->anime->poster_url),'banner_url'=>Media::publicUrl($s->banner_url),
            'is_featured'=>$s->is_featured,'featured_order'=>$s->featured_order,
            'release_schedule'=>$s->release_day ? ['day'=>$s->release_day,'time'=>$s->release_time,'timezone'=>$s->release_timezone] : null,
            'latest_episode'=>$s->latestPublishedEpisode?->number,'latest_episode_id'=>$s->latestPublishedEpisode?->id,
            'web_url'=>PublicUrls::season($s),'seo'=>SeoDefaults::metadata($s,$s->title,$s->description)];
    }
    private function episodeData(Episode $e): array
    {
        $title=$e->title ?: $e->season->title.' Episode '.$e->number;
        return ['id'=>$e->id,'season_id'=>$e->season_id,'anime_id'=>$e->season->anime_id,'anime_slug'=>$e->season->anime->slug,
            'season_number'=>$e->season->number,'number'=>$e->number,'title'=>$title,'description'=>$e->description,
            'thumbnail_url'=>Media::publicUrl($e->thumbnail_url ?: $e->season->poster_url ?: $e->season->anime->poster_url),
            'published_at'=>$e->published_at?->toISOString(),'web_url'=>PublicUrls::episode($e),'seo'=>SeoDefaults::metadata($e,$title,$e->description)];
    }
    public function animes(Request $r)
    {
        $v=$r->validate(['q'=>['nullable','string','max:100'],'genre'=>['nullable','string','max:180'],'status'=>['nullable','in:upcoming,ongoing,completed'],'type'=>['nullable','in:series,movie'],'per_page'=>['nullable','integer','between:1,50']]);
        $q=$v['q']??'';
        $p=Anime::published()->with(['studio','genres'])->when($q!=='',fn($b)=>$b->where(fn($x)=>$x->where('title','like','%'.$q.'%')->orWhere('original_title','like','%'.$q.'%')->orWhere('aliases','like','%'.$q.'%')))
            ->when(!empty($v['genre']),fn($b)=>$b->whereHas('genres',fn($g)=>$g->where('slug',$v['genre'])))->when(!empty($v['status']),fn($b)=>$b->where('status',$v['status']))->when(!empty($v['type']),fn($b)=>$b->where('type',$v['type']))->orderByDesc('id')->paginate($v['per_page']??20)->withQueryString();
        return response()->json($p->through(fn($a)=>$this->animeData($a)));
    }
    public function anime(int $id)
    {
        $a=Anime::published()->with(['studio','genres'])->findOrFail($id);
        return response()->json(['data'=>$this->animeData($a)+['rating'=>\App\Services\Members\Library::ratingSummary($a->id)]]);
    }
    public function seasons(int $id)
    {
        $a=Anime::published()->findOrFail($id);
        $s=$a->seasons()->published()->with(['anime','latestPublishedEpisode'])->get();
        return response()->json(['data'=>$s->map(fn($x)=>$this->seasonData($x))]);
    }
    public function season(int $id)
    {
        $s=Season::published()->with(['anime','latestPublishedEpisode'])->findOrFail($id);
        return response()->json(['data'=>$this->seasonData($s)]);
    }
    public function episodes(Request $r,int $id)
    {
        $s=Season::published()->findOrFail($id);
        $v=$r->validate(['per_page'=>['nullable','integer','between:1,50']]);
        $p=$s->episodes()->published()->with('season.anime')->orderByDesc('number')->paginate($v['per_page']??20)->withQueryString();
        return response()->json($p->through(fn($e)=>$this->episodeData($e)));
    }
    public function episode(int $id)
    {
        $e=Episode::published()->with('season.anime')->findOrFail($id);
        return response()->json(['data'=>$this->episodeData($e)]);
    }
    public function sources(int $id)
    {
        $e=Episode::published()->findOrFail($id);
        $data=$e->sources()->where('rights_confirmed',true)->get()->map(function($s){
            $video=VideoProvider::normalize($s->source_url);
            return $video ? ['id'=>$s->id,'provider'=>$video['provider'],'embed_url'=>$video['embed_url'],'language'=>$s->language,'quality'=>$s->quality] : null;
        })->filter()->unique(fn($source)=>VideoProvider::identity($source['embed_url']))->values();
        return response()->json(['data'=>$data])->header('Cache-Control','private, no-store');
    }
    public function home()
    {
        $featured=Season::featured()->whereNotNull('banner_url')->with(['anime','latestPublishedEpisode'])->limit(12)->get();
        $latest=Episode::published()->with('season.anime')->orderByDesc('published_at')->orderByDesc('id')->limit(20)->get();
        $recent=Anime::published()->with(['studio','genres'])->latest('id')->limit(10)->get();
        return response()->json(['data'=>[
            'featured'=>$featured->map(fn($s)=>$this->seasonData($s)),
            'latest'=>$latest->map(fn($e)=>$this->episodeData($e)),
            'recent'=>$recent->map(fn($a)=>$this->animeData($a)),
        ]]);
    }
    public function featured()
    {
        $s=Season::featured()->whereNotNull('banner_url')->with(['anime','latestPublishedEpisode'])->limit(12)->get();
        return response()->json(['data'=>$s->map(fn($x)=>$this->seasonData($x))]);
    }
    public function latest(Request $r)
    {
        $v=$r->validate(['per_page'=>['nullable','integer','between:1,50']]);
        $p=Episode::published()->with('season.anime')->orderByDesc('published_at')->orderByDesc('id')->paginate($v['per_page']??20)->withQueryString();
        return response()->json($p->through(fn($e)=>$this->episodeData($e)));
    }
    public function schedule()
    {
        $s=Season::published()->where('status','ongoing')->whereNotNull('release_day')->with(['anime','latestPublishedEpisode'])->orderBy('release_day')->orderBy('release_time')->get();
        return response()->json(['data'=>$s->map(fn($x)=>$this->seasonData($x))]);
    }
    public function genres()
    {
        return response()->json(['data'=>Genre::whereHas('animes',fn($a)=>$a->published())->orderBy('name')->get(['id','name','slug'])]);
    }
}
