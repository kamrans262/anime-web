<?php
namespace App\Services\Catalog;

use App\Models\{Anime,Season,Episode,Article};

final class PublicUrls
{
    public static function absolute(string $path): string { return rtrim((string)config('app.url'),'/').'/'.ltrim($path,'/'); }
    public static function route(string $name,array $params=[]): string {return self::absolute(route($name,$params,false));}
    public static function anime(Anime $a): string {return self::route('public.anime',['slug'=>$a->slug]);}
    public static function homeWatch(Anime $a): string
    {
        $s=$a->relationLoaded('seasons')?$a->seasons->first():null;
        return $s?->latestPublishedEpisode?self::episode($s->latestPublishedEpisode->setRelation('season',$s->setRelation('anime',$a))):self::anime($a);
    }
    public static function season(Season $s): string {return self::route('public.season',['slug'=>$s->anime->slug,'season'=>$s->number]);}
    public static function episode(Episode $e): string {return $e->season->number===1 ? self::route('public.episode',['slug'=>$e->season->anime->slug,'episode'=>$e->number]) : self::route('public.episode.season',['slug'=>$e->season->anime->slug,'season'=>$e->season->number,'episode'=>$e->number]);}
    public static function article(Article $a): string {return self::route('public.article',['slug'=>$a->anime->slug,'kind'=>$a->kind,'article'=>$a->slug]);}
}
