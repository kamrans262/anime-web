<?php
namespace App\Http\Controllers;

use App\Models\{Anime,Season,Episode,Article,Genre};
use App\Services\Catalog\{PublicUrls as Url,PublicSeo};
use Illuminate\Http\Request;

class SitemapController extends Controller
{
    private const LIMIT=1000;
    private function authorizeHost(Request $r): void
    {
        abort_unless(PublicSeo::enabled() && strtolower($r->getHost())===strtolower(trim((string)config('seo.public_host'))),404);
    }
    private function query(string $type)
    {
        return match($type){
            'anime'=>Anime::published(),
            'seasons'=>Season::published(),
            'episodes'=>Episode::published(),
            'articles'=>Article::published(),
            'genres'=>Genre::whereHas('animes',fn($a)=>$a->published()),
            default=>abort(404),
        };
    }
    private function xml(string $body)
    {
        return response('<?xml version="1.0" encoding="UTF-8"?>'.$body,200,['Content-Type'=>'application/xml; charset=UTF-8','Cache-Control'=>'public, max-age=300']);
    }
    private function esc(string $value): string {return htmlspecialchars($value,ENT_XML1|ENT_QUOTES,'UTF-8');}
    public function index(Request $r)
    {
        $this->authorizeHost($r);$body='<sitemapindex xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        $types=['pages'=>Anime::published()->exists()?1:0];
        foreach(['anime','seasons','episodes','articles','genres'] as $type)$types[$type]=(int)ceil($this->query($type)->count()/self::LIMIT);
        foreach($types as $type=>$count)for($i=1;$i<=$count;$i++)$body.='<sitemap><loc>'.$this->esc(Url::route('sitemap.show',['type'=>$type,'page'=>$i])).'</loc></sitemap>';
        return $this->xml($body.'</sitemapindex>');
    }
    public function show(Request $r,string $type,int $page)
    {
        $this->authorizeHost($r);abort_if($page<1 || $page>100000,404);$urls=[];
        if($type==='pages'){
            abort_unless($page===1 && Anime::published()->exists(),404);
            $names=['public.home','public.catalog'];
            if(Anime::published()->where('status','ongoing')->exists())$names[]='public.ongoing';
            if(Anime::published()->where('status','completed')->exists())$names[]='public.completed';
            if(Anime::published()->where('type','movie')->exists())$names[]='public.movies';
            if(Season::published()->where('status','ongoing')->whereNotNull('release_day')->exists())$names[]='public.schedule';
            if(Article::published()->exists())$names[]='public.articles';
            foreach($names as $name)$urls[]=Url::route($name);
        }else{
            $q=$this->query($type);
            if(in_array($type,['seasons','articles'],true))$q->with('anime');
            if($type==='episodes')$q->with('season.anime');
            $rows=$q->orderBy('id')->forPage($page,self::LIMIT)->get();abort_if($rows->isEmpty(),404);
            foreach($rows as $row)$urls[]=match($type){'anime'=>Url::anime($row),'seasons'=>Url::season($row),'episodes'=>Url::episode($row),'articles'=>Url::article($row),'genres'=>Url::route('public.genre',['genre'=>$row->slug])};
        }
        $body='<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';
        foreach($urls as $url)$body.='<url><loc>'.$this->esc($url).'</loc></url>';
        return $this->xml($body.'</urlset>');
    }
}
