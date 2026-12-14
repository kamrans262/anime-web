<?php
namespace App\Http\Controllers;

use App\Models\{Anime,Season,Episode,Genre,Article};
use App\Services\Catalog\{PublicUrls as Url,PublicSeo,SeoDefaults,Media,VideoProvider};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class PublicSiteController extends Controller
{
    private function queryData(Request $r,array $rules): array
    {
        $v=Validator::make($r->query(),$rules);
        abort_if($v->fails(),404);
        return $v->validated();
    }
    private function homeWatchTargets($items)
    {
        $items->load(['seasons'=>fn($q)=>$q->published()->whereHas('episodes',fn($e)=>$e->published())->reorder('number','desc')->limit(1)->with('latestPublishedEpisode')]);
        foreach($items as $anime){
            $season=$anime->seasons->first();
            if($season)$season->setRelation('anime',$anime);
        }
        return $items;
    }

    private function render(Request $r,string $view,array $data,array $meta,array $crumbs=[],array $schema=[])
    {
        $meta+=['image'=>null,'canonical'=>Url::absolute($r->path()==='/' ? '/' : '/'.$r->path())];
        if($crumbs && count($crumbs)>1) $schema[]=PublicSeo::breadcrumbs($crumbs);
        $id=match($view){'anime'=>$data['anime']->id,'season'=>$data['season']->id,'episode'=>$data['episode']->id,'article'=>$data['article']->id,default=>0};
        $r->attributes->set('analytics.page',[$view,$id]);
        return view('site.'.$view,$data+compact('meta','crumbs','schema')+[
            'noindex'=>!PublicSeo::mayIndex($r),
            'sidebarAnime'=>$view==='home'?$this->homeWatchTargets(Anime::published()->latest('id')->limit(8)->get()):Anime::published()->latest('id')->limit(8)->get(),
            'adSlots'=>\App\Services\Monetization\Ads::active(),
            'sidebarGenres'=>Genre::whereHas('animes',fn($q)=>$q->published())->orderBy('name')->limit(35)->get(),
        ]);
    }
    private function meta($model,string $title,?string $description,string $canonical,?string $image=null): array
    {
        return SeoDefaults::metadata($model,$title,$description)+['canonical'=>$canonical,'image'=>Media::publicUrl($image)];
    }
    private function basic(string $title,string $description,string $canonical): array
    {
        return ['title'=>$title.' | Donghua4All','description'=>$description,'canonical'=>$canonical];
    }
    private function animeRecord(string $slug): Anime {return Anime::published()->where('slug',$slug)->with(['genres','studio'])->firstOrFail();}
    private function seasonRecord(Anime $a,int $number): Season {return $a->seasons()->published()->where('number',$number)->with(['anime','latestPublishedEpisode'])->firstOrFail();}
    private function baseCrumbs(): array {return ['Home'=>Url::route('public.home'),'Donghua'=>Url::route('public.catalog')];}
    private function pageCanonical(Request $r,string $url,$items): string
    {
        abort_if($items->currentPage()>$items->lastPage(),404);
        if($items->isEmpty()) $r->attributes->set('seo.noindex',true);
        $query=[]; if($items->currentPage()>1)$query['page']=$items->currentPage();
        return $url.($query ? '?'.http_build_query($query,'','&',PHP_QUERY_RFC3986) : '');
    }
    public function home(Request $r)
    {
        $featured=Season::featured()->whereNotNull('banner_url')->with(['anime','latestPublishedEpisode'])->limit(12)->get();
        $latest=Episode::published()->with('season.anime')->orderByDesc('published_at')->orderByDesc('id')->limit(20)->get();
        $recent=$this->homeWatchTargets(Anime::published()->latest('id')->limit(10)->get());
        $popular=$this->homeWatchTargets(\App\Services\Monetization\Analytics::popular(7,5));
        if($recent->isEmpty()) $r->attributes->set('seo.noindex',true);
        return $this->render($r,'home',compact('featured','latest','recent','popular'),$this->basic('Chinese Animation','Discover Chinese animation, browse donghua seasons and find the latest published episodes.',Url::route('public.home')),[],[['@type'=>'WebSite','name'=>'Donghua4All','url'=>Url::route('public.home')]]);
    }
    public function catalog(Request $r,?string $genre=null)
    {
        $v=$this->queryData($r,['q'=>['nullable','string','max:100'],'status'=>['nullable','in:ongoing,completed,upcoming'],'type'=>['nullable','in:series,movie'],'sort'=>['nullable','in:latest,az'],'genre'=>['nullable','string','max:190'],'page'=>['nullable','integer','min:1','max:100000']]);
        $name=$r->route()->getName();
        $status=match($name){'public.ongoing'=>'ongoing','public.completed'=>'completed',default=>$v['status']??null};
        $type=$name==='public.movies'?'movie':($v['type']??null);
        $g=$genre ? Genre::where('slug',$genre)->whereHas('animes',fn($q)=>$q->published())->firstOrFail() : null;
        $genreFilter=$g?->slug ?? ($v['genre']??null);
        $query=Anime::published()->with('genres')->when($status,fn($q)=>$q->where('status',$status))->when($type,fn($q)=>$q->where('type',$type))->when($genreFilter,fn($q)=>$q->whereHas('genres',fn($x)=>$x->where('slug',$genreFilter)));
        if(!empty($v['q']))$query->where(fn($q)=>$q->where('title','like','%'.$v['q'].'%')->orWhere('original_title','like','%'.$v['q'].'%')->orWhere('aliases','like','%'.$v['q'].'%'));
        $items=($v['sort']??'latest')==='az'?$query->orderBy('title')->orderBy('id')->paginate(30):$query->latest('id')->paginate(30);
        $items->withQueryString();
        $heading=$g ? $g->name.' Donghua' : match($name){'public.ongoing'=>'Ongoing Donghua','public.completed'=>'Completed Donghua','public.movies'=>'Donghua Movies',default=>!empty($v['q'])?'Search results for '.$v['q']:'Donghua List'};
        $canonical=$this->pageCanonical($r,Url::route($name,$g?['genre'=>$g->slug]:[]),$items);
        return $this->render($r,'catalog',compact('items','heading','status','type','genreFilter'),$this->basic($heading,'Browse '.$heading.' and find series, seasons and episode information.',$canonical),$this->baseCrumbs()+($name==='public.catalog'?[]:[$heading=>Url::route($name,$g?['genre'=>$g->slug]:[])]));
    }
    public function anime(Request $r,string $slug)
    {
        $anime=$this->animeRecord($slug);
        $seasons=$anime->seasons()->published()->with(['anime','latestPublishedEpisode','episodes'=>fn($q)=>$q->published()->orderByDesc('number')->limit(25)])->get();
        $articles=Article::published()->where('anime_id',$anime->id)->with('anime')->latest('published_at')->limit(12)->get();
        $kinds=Article::published()->where('anime_id',$anime->id)->distinct()->pluck('kind');
        $related=Anime::published()->whereKeyNot($anime->id)->whereHas('genres',fn($q)=>$q->whereIn('genres.id',$anime->genres->modelKeys()))->limit(10)->get();
        $ratingSummary=\App\Services\Members\Library::ratingSummary($anime->id);
        $memberState=$r->user()?->isMemberActive() ? \App\Services\Members\Library::animeState($r->user(),$anime->id) : null;
        $latestSeason=$seasons->filter(fn($s)=>$s->latestPublishedEpisode)->last();
        $canonical=Url::anime($anime);
        $schema=['@type'=>$anime->type==='movie'?'Movie':'TVSeries','name'=>$anime->title,'url'=>$canonical,'description'=>$anime->description];
        if($anime->poster_url)$schema['image']=Media::publicUrl($anime->poster_url);
        if($anime->original_title)$schema['alternateName']=$anime->original_title;
        return $this->render($r,'anime',compact('anime','seasons','articles','kinds','related','latestSeason','ratingSummary','memberState'),$this->meta($anime,$anime->title,$anime->description,$canonical,$anime->poster_url)+['image_alt'=>($anime->catalog_details['poster_alt']??null) ?: $anime->title.' poster'],$this->baseCrumbs()+[$anime->title=>$canonical],[$schema]);
    }
    public function season(Request $r,string $slug,int $season)
    {
        $anime=$this->animeRecord($slug);$record=$this->seasonRecord($anime,$season);
        $this->queryData($r,['page'=>['nullable','integer','min:1','max:100000']]);
        $episodes=$record->episodes()->published()->with('season.anime')->orderByDesc('number')->paginate(50)->withQueryString();
        $canonical=$this->pageCanonical($r,Url::season($record),$episodes);
        // A season synopsis is meaningful even before its first release.
        if($record->description && $episodes->currentPage()===1)$r->attributes->set('seo.noindex',false);
        $title=$anime->title.' — Season '.$record->number;
        $schema=['@type'=>'TVSeason','name'=>$record->title,'seasonNumber'=>$record->number,'url'=>Url::season($record),'partOfSeries'=>['@type'=>'TVSeries','name'=>$anime->title,'url'=>Url::anime($anime)]];
        return $this->render($r,'season',['anime'=>$anime,'season'=>$record,'episodes'=>$episodes],$this->meta($record,$title,$record->description,$canonical,$record->poster_url?:$anime->poster_url),$this->baseCrumbs()+[$anime->title=>Url::anime($anime),'Season '.$record->number=>Url::season($record)],[$schema]);
    }
    public function watch(Request $r,string $slug,int $episode)
    {
        return $this->episode($r,$slug,1,$episode);
    }

    public function legacyEpisode(Request $r,string $slug,int $season,int $episode)
    {
        $anime=$this->animeRecord($slug);
        $record=$this->seasonRecord($anime,$season);
        $e=$record->episodes()->published()->where('number',$episode)->firstOrFail();
        $e->setRelation('season',$record);
        return redirect()->to(Url::episode($e),301);
    }

    public function episode(Request $r,string $slug,int $season,int $episode)
    {
        $anime=$this->animeRecord($slug);$record=$this->seasonRecord($anime,$season);
        $e=$record->episodes()->published()->where('number',$episode)->with('season.anime')->firstOrFail();
        if($season===1&&$r->routeIs('public.episode.season'))return redirect()->to(Url::episode($e),301);
        $sources=$e->sources()->where('rights_confirmed',true)->get()->map(function($s){
            $video=VideoProvider::normalize($s->source_url);
            return $video ? $video+['id'=>$s->id,'language'=>$s->language,'quality'=>$s->quality,'uploaded_on'=>$s->uploaded_on] : null;
        })->filter()->unique(fn($source)=>VideoProvider::identity($source['embed_url']))->values();
        abort_if($sources->isEmpty(),404);
        $prev=$record->episodes()->published()->where('number','<',$episode)->orderByDesc('number')->first();
        $next=$record->episodes()->published()->where('number','>',$episode)->orderBy('number')->first();
        foreach([$prev,$next] as $link)if($link)$link->setRelation('season',$record);
        $nearby=$record->episodes()->published()->reorder('number','desc')->select('id','season_id','number')->get();
        $nearby->each(fn($x)=>$x->setRelation('season',$record));
        $title=$anime->title.' Season '.$record->number.' Episode '.$e->number;
        $canonical=Url::episode($e);
        $context=$anime->genres->pluck('name')->take(3)->implode(', ');
        $description=$e->description ?: $title.($e->title?' — '.$e->title:'').'.'.($context?' '.$context.' donghua.':'').' Browse the season and available video sources.';
        $schema=[['@type'=>'TVEpisode','name'=>$e->title ?: $title,'episodeNumber'=>$e->number,'url'=>$canonical,'partOfSeason'=>['@type'=>'TVSeason','seasonNumber'=>$record->number,'url'=>Url::season($record)],'partOfSeries'=>['@type'=>'TVSeries','name'=>$anime->title,'url'=>Url::anime($anime)]]];
        $primary=$sources->first();
        if($e->thumbnail_url && $primary['uploaded_on']){
            $schema[]=['@type'=>'VideoObject','name'=>$title,'description'=>$description,'thumbnailUrl'=>[Media::publicUrl($e->thumbnail_url)],'uploadDate'=>$primary['uploaded_on'],'embedUrl'=>$primary['embed_url']];
        }
        $ratingSummary=\App\Services\Members\Library::ratingSummary($anime->id);
        $memberState=$r->user()?->isMemberActive() ? \App\Services\Members\Library::animeState($r->user(),$anime->id) : null;
        return $this->render($r,'episode',['ratingSummary'=>$ratingSummary,'memberState'=>$memberState,'anime'=>$anime,'season'=>$record,'episode'=>$e,'sources'=>$sources,'prev'=>$prev,'next'=>$next,'nearby'=>$nearby,'heading'=>$title],$this->meta($e,$title,$description,$canonical,$e->thumbnail_url?:$record->poster_url?:$anime->poster_url),$this->baseCrumbs()+[$anime->title=>Url::anime($anime),'Season '.$record->number=>Url::season($record),'Episode '.$episode=>$canonical],$schema);
    }
    public function schedule(Request $r)
    {
        $seasons=Season::published()->where('status','ongoing')->whereNotNull('release_day')->with(['anime','latestPublishedEpisode'])->orderBy('release_day')->orderBy('release_time')->get()->groupBy('release_day');
        if($seasons->isEmpty())$r->attributes->set('seo.noindex',true);
        return $this->render($r,'schedule',compact('seasons'),$this->basic('Weekly Release Schedule','Browse the announced weekly donghua release schedule and time zones.',Url::route('public.schedule')),['Home'=>Url::route('public.home'),'Schedule'=>Url::route('public.schedule')]);
    }
    public function articles(Request $r,?string $slug=null,?string $kind=null)
    {
        $this->queryData($r,['page'=>['nullable','integer','min:1','max:100000']]);
        $anime=$slug?$this->animeRecord($slug):null;
        if($kind)abort_unless(isset(Article::KINDS[$kind]),404);
        $items=Article::published()->with('anime')->when($anime,fn($q)=>$q->where('anime_id',$anime->id))->when($kind,fn($q)=>$q->where('kind',$kind))->latest('published_at')->orderByDesc('id')->paginate(24);
        if($anime && $items->total()===0)abort(404);
        $heading=$anime?$anime->title.' — '.Article::KINDS[$kind].' articles':'Donghua Articles and Guides';
        $base=$anime?Url::route('public.article-kind',['slug'=>$slug,'kind'=>$kind]):Url::route('public.articles');
        return $this->render($r,'articles',compact('items','heading','anime'),$this->basic($heading,'Explore '.$heading.'.',$this->pageCanonical($r,$base,$items)),['Home'=>Url::route('public.home')]+($anime?[$anime->title=>Url::anime($anime)]:[])+[$heading=>$base]);
    }
    public function article(Request $r,string $slug,string $kind,string $article)
    {
        $anime=$this->animeRecord($slug);abort_unless(isset(Article::KINDS[$kind]),404);
        $record=Article::published()->where('anime_id',$anime->id)->where('kind',$kind)->where('slug',$article)->with('anime')->firstOrFail();
        $related=Article::published()->where('anime_id',$anime->id)->whereKeyNot($record->id)->with('anime')->latest('published_at')->limit(8)->get();
        $canonical=Url::article($record);
        $schema=['@type'=>'Article','headline'=>$record->title,'description'=>$record->summary,'url'=>$canonical,'datePublished'=>$record->published_at->toISOString(),'dateModified'=>$record->updated_at->toISOString(),'publisher'=>['@type'=>'Organization','name'=>'Donghua4All']];
        if($record->image_url)$schema['image']=Media::publicUrl($record->image_url);
        return $this->render($r,'article',['anime'=>$anime,'article'=>$record,'related'=>$related],$this->meta($record,$record->title,$record->summary,$canonical,$record->image_url),['Home'=>Url::route('public.home'),$anime->title=>Url::anime($anime),Article::KINDS[$kind]=>Url::route('public.article-kind',['slug'=>$slug,'kind'=>$kind]),$record->title=>$canonical],[$schema]);
    }
    public function random(){ $a=Anime::published()->inRandomOrder()->first(); return redirect($a?Url::anime($a):Url::route('public.catalog')); }
    public function bookmarks(Request $r){if($r->user()?->isMemberActive())return redirect()->route('member.library',['kind'=>'bookmarks']);$r->attributes->set('seo.noindex',true);return $this->render($r,'bookmarks',[],$this->basic('Bookmarks','Your saved donghua.',Url::route('site.bookmarks')));}
}
