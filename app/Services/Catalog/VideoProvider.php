<?php
namespace App\Services\Catalog;

final class VideoProvider
{
    // Bound inputs and storage without the previous five-server bottleneck.
    public const MAX_SOURCES = 30;

    /** Identity of an official hosted video, independent of player URL format. */
    public static function identity(string $url): ?string
    {
        $video=self::normalize($url);
        if(!$video) return null;
        $path=parse_url($video['embed_url'],PHP_URL_PATH);
        if($video['provider']==='dailymotion' && str_starts_with($video['embed_url'],'https://geo.dailymotion.com/')) {
            parse_str(parse_url($video['embed_url'],PHP_URL_QUERY)??'',$query);
            return 'dailymotion:'.$query['video'];
        }
        return $video['provider'].':'.basename($path);
    }

    // Only official HTTPS player URLs are emitted. No fetching or proxying remote URLs.
    public static function normalize(string $url): ?array
    {
        $p = parse_url(trim($url));
        if (!is_array($p) || ($p['scheme'] ?? '') !== 'https' || isset($p['user'],$p['pass']) || isset($p['user']) || isset($p['port'])) return null;
        $host = strtolower($p['host'] ?? '');
        $path = $p['path'] ?? '';
        parse_str($p['query'] ?? '', $query);
        $id = null;
        if (in_array($host,['www.dailymotion.com','dailymotion.com','geo.dailymotion.com','dai.ly'],true)) {
            if (preg_match('~^/(?:embed/)?video/([a-zA-Z0-9]+)(?:_[^/]*)?/?$~D',$path,$m)) $id=$m[1];
            elseif ($host === 'dai.ly' && preg_match('~^/([a-zA-Z0-9]+)/?$~D',$path,$m)) $id=$m[1];
            elseif ($host === 'geo.dailymotion.com' && preg_match('~^/player/[a-zA-Z0-9_-]+\.html$~D',$path) && is_string($query['video'] ?? null)) $id=$query['video'];
            if (is_string($id) && preg_match('/^[a-zA-Z0-9]{1,32}$/D',$id)) {
                // Preserve a supplied official player ID, otherwise use the official legacy embed URL.
                $embed = $host==='geo.dailymotion.com' ? 'https://geo.dailymotion.com'.$path.'?video='.$id : 'https://www.dailymotion.com/embed/video/'.$id;
                return ['provider'=>'dailymotion','embed_url'=>$embed];
            }
        }
        if (in_array($host,['www.youtube.com','youtube.com','m.youtube.com','www.youtube-nocookie.com','youtube-nocookie.com','youtu.be'],true)) {
            if ($host === 'youtu.be') $id = trim($path,'/');
            elseif ($path === '/watch') $id = $query['v'] ?? null;
            elseif (preg_match('~^/(?:embed|shorts)/([a-zA-Z0-9_-]+)/?$~D',$path,$m)) $id=$m[1];
            if (is_string($id) && preg_match('/^[a-zA-Z0-9_-]{11}$/D',$id)) return ['provider'=>'youtube','embed_url'=>'https://www.youtube-nocookie.com/embed/'.$id];
        }
        if (in_array($host,['rumble.com','www.rumble.com'],true) && preg_match('~^/embed/(v[a-zA-Z0-9]+)/?$~D',$path,$m)) {
            return ['provider'=>'rumble','embed_url'=>'https://rumble.com/embed/'.$m[1].'/'];
        }
        return null;
    }
}
