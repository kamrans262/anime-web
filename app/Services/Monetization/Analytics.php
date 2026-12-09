<?php
namespace App\Services\Monetization;
use App\Models\Anime;
use Illuminate\Support\Facades\DB;

final class Analytics
{
    public static function record(string $kind,int $id): void
    {
        DB::table('daily_page_views')->upsert([['day'=>now('UTC')->toDateString(),'kind'=>$kind,'content_id'=>$id,'views'=>1]],['day','kind','content_id'],['views'=>DB::raw('views + 1')]);
    }
    public static function popular(int $days=7,int $limit=10)
    {
        $from=now('UTC')->subDays($days-1)->toDateString();
        $episodeTotals=DB::table('daily_page_views')->join('episodes','episodes.id','=','daily_page_views.content_id')->join('seasons','seasons.id','=','episodes.season_id')
            ->where('daily_page_views.kind','episode')->where('day','>=',$from)->where('seasons.is_published',true)->where('episodes.is_published',true)->where('episodes.published_at','<=',now())
            ->whereExists(fn($q)=>$q->selectRaw('1')->from('episode_sources')->whereColumn('episode_sources.episode_id','episodes.id')->where('rights_confirmed',true))
            ->groupBy('seasons.anime_id')->selectRaw('seasons.anime_id, SUM(daily_page_views.views) as total');
        return Anime::published()->joinSub($episodeTotals,'traffic',fn($j)=>$j->on('traffic.anime_id','=','animes.id'))
            ->select('animes.*','traffic.total as page_views')->orderByDesc('traffic.total')->orderBy('animes.id')->limit($limit)->get();
    }
    public static function report(int $days): array
    {
        $from=now('UTC')->subDays($days-1)->toDateString();
        $q=DB::table('daily_page_views')->where('day','>=',$from);
        $byDay=(clone $q)->selectRaw('day, SUM(views) as total')->groupBy('day')->pluck('total','day');
        $byKind=(clone $q)->selectRaw('kind, SUM(views) as total')->groupBy('kind')->pluck('total','kind');
        $daily=[];for($i=$days-1;$i>=0;$i--){$date=now('UTC')->subDays($i)->toDateString();$daily[]=['day'=>$date,'views'=>(int)($byDay[$date]??0)];}
        return ['total'=>(int)$q->sum('views'),'byKind'=>$byKind,'daily'=>$daily,'popular'=>self::popular($days)];
    }
}
