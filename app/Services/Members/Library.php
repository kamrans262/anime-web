<?php
namespace App\Services\Members;

use App\Models\{Anime,Episode,User};
use App\Services\Catalog\{Media,PublicUrls};
use Illuminate\Support\Facades\DB;

final class Library
{
    private static function table(string $kind): string
    {
        return match($kind){'bookmarks'=>'bookmarks','follows'=>'anime_follows',default=>throw new \InvalidArgumentException('Invalid library type')};
    }
    public static function contains(User $u,string $kind,int $anime): bool
    {
        return DB::table(self::table($kind))->where('user_id',$u->id)->where('anime_id',$anime)->exists();
    }
    public static function add(User $u,string $kind,int $anime): void
    {
        Anime::published()->findOrFail($anime);
        $now=now();
        DB::table(self::table($kind))->upsert([['user_id'=>$u->id,'anime_id'=>$anime,'created_at'=>$now,'updated_at'=>$now]],['user_id','anime_id'],['updated_at']);
    }
    public static function remove(User $u,string $kind,int $anime): void
    {
        DB::table(self::table($kind))->where('user_id',$u->id)->where('anime_id',$anime)->delete();
    }
    public static function list(User $u,string $kind,int $perPage=20)
    {
        $table=self::table($kind);
        return Anime::published()->join($table,fn($j)=>$j->on($table.'.anime_id','=','animes.id')->where($table.'.user_id',$u->id))
            ->select('animes.*')->orderByDesc($table.'.updated_at')->orderByDesc('animes.id')->paginate($perPage)->withQueryString();
    }
    public static function animeData(Anime $a): array
    {
        return ['id'=>$a->id,'slug'=>$a->slug,'title'=>$a->title,'poster_url'=>Media::publicUrl($a->poster_url),'status'=>$a->status,'web_url'=>PublicUrls::anime($a)];
    }
    public static function progress(User $u,int $episode,array $data): void
    {
        Episode::published()->findOrFail($episode);
        $now=now();
        DB::table('watch_history')->upsert([['user_id'=>$u->id,'episode_id'=>$episode,'position_seconds'=>$data['position_seconds'],
            'duration_seconds'=>$data['duration_seconds']??null,'completed'=>$data['completed']??false,'watched_at'=>$now,'created_at'=>$now,'updated_at'=>$now]],
            ['user_id','episode_id'],['position_seconds','duration_seconds','completed','watched_at','updated_at']);
    }
    public static function history(User $u,int $perPage=20)
    {
        return Episode::published()->join('watch_history',fn($j)=>$j->on('watch_history.episode_id','=','episodes.id')->where('watch_history.user_id',$u->id))
            ->select('episodes.*','watch_history.position_seconds','watch_history.duration_seconds','watch_history.completed','watch_history.watched_at')
            ->with('season.anime')->orderByDesc('watch_history.watched_at')->orderByDesc('episodes.id')->paginate($perPage)->withQueryString();
    }
    public static function historyData(Episode $e): array
    {
        return ['episode_id'=>$e->id,'anime_id'=>$e->season->anime_id,'anime_title'=>$e->season->anime->title,'season_number'=>$e->season->number,'episode_number'=>$e->number,
            'thumbnail_url'=>Media::publicUrl($e->thumbnail_url ?: $e->season->poster_url ?: $e->season->anime->poster_url),'web_url'=>PublicUrls::episode($e),
            'position_seconds'=>(int)$e->position_seconds,'duration_seconds'=>$e->duration_seconds!==null?(int)$e->duration_seconds:null,
            'completed'=>(bool)$e->completed,'watched_at'=>\Illuminate\Support\Carbon::parse($e->watched_at)->toISOString()];
    }
    public static function removeHistory(User $u,int $episode): void
    {
        DB::table('watch_history')->where('user_id',$u->id)->where('episode_id',$episode)->delete();
    }
    public static function rating(User $u,int $anime,int $score): array
    {
        Anime::published()->findOrFail($anime);
        $now=now();
        DB::table('ratings')->upsert([['user_id'=>$u->id,'anime_id'=>$anime,'score'=>$score,'created_at'=>$now,'updated_at'=>$now]],['user_id','anime_id'],['score','updated_at']);
        return self::ratingSummary($anime);
    }
    public static function removeRating(User $u,int $anime): void
    {
        DB::table('ratings')->where('user_id',$u->id)->where('anime_id',$anime)->delete();
    }
    public static function ratingSummary(int $anime): array
    {
        $row=DB::table('ratings')->join('users','users.id','=','ratings.user_id')->where('ratings.anime_id',$anime)->where('users.is_active',true)->where('users.role','member')
            ->selectRaw('COUNT(*) as total, AVG(ratings.score) as average')->first();
        return ['count'=>(int)$row->total,'average'=>$row->average!==null?round((float)$row->average,2):null,'scale'=>5];
    }
    public static function animeState(User $u,int $anime): array
    {
        Anime::published()->findOrFail($anime);
        $score=DB::table('ratings')->where('user_id',$u->id)->where('anime_id',$anime)->value('score');
        return ['bookmarked'=>self::contains($u,'bookmarks',$anime),'following'=>self::contains($u,'follows',$anime),'rating'=>$score!==null?(int)$score:null];
    }
    public static function progressRules(): array
    {
        return ['position_seconds'=>['required','integer','min:0','max:604800'],'duration_seconds'=>['nullable','integer','min:1','max:604800','gte:position_seconds'],'completed'=>['required','boolean']];
    }
}
