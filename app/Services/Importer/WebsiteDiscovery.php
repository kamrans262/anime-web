<?php
namespace App\Services\Importer;

use Illuminate\Support\Facades\Cache;
use RuntimeException;

final class WebsiteDiscovery
{
    public function __construct(private FeedTransport $transport,private WebsiteCatalogParser $parser) {}

    public function enabled(string $provider): bool
    {
        return config('importer.websites.'.$provider.'.authorized')===true &&
            in_array($provider,['donghuaworld','chineseanimetv','donghua4k','animexin'],true);
    }

    public static function mediaPermitted(string $provider): bool
    {
        return in_array($provider,['donghuaworld','chineseanimetv','donghua4k','animexin'],true) &&
            config('importer.websites.'.$provider.'.authorized')===true &&
            config('importer.websites.'.$provider.'.media_authorized')===true;
    }

    public function episodeMedia(string $provider,string $slug,int $number,string $path): array
    {
        if(!self::mediaPermitted($provider)) throw new RuntimeException('Authorized media discovery is disabled.');
        if(!preg_match('/^[a-z0-9][a-z0-9-]{0,150}$/D',$slug)||$number<1||$number>100000||strlen($path)>255)
            throw new RuntimeException('Invalid reviewed episode identity.');
        $prefixes=array_unique([$slug,preg_replace('/-20[0-9]{2}$/','',$slug)]);
        $prefixPattern=implode('|',array_map(fn($s)=>preg_quote($s,'~'),$prefixes));
        if(!preg_match('~^/'.($provider==='chineseanimetv'?'watch/':'').'(?:'.$prefixPattern.')-episode-'.preg_quote((string)$number,'~').'(?:-[a-z0-9-]+)?/?$~D',$path)||
            preg_match('/\b(?:preview|trailer|teaser|upcoming|pv|special|recap)\b/i',$path))
            throw new RuntimeException('Invalid reviewed episode path.');
        [$html]=$this->fetch($provider,$path);
        return (new MediaCandidateParser())->parse($html,$number);
    }

    private function fetch(string $provider,string $path,bool $image=false,?string $imageHost=null): array
    {
        if(!$this->enabled($provider)) throw new RuntimeException('Website discovery is disabled.');
        $host=$imageHost??config('importer.websites.'.$provider.'.host');
        if(!is_string($host) || !str_starts_with($path,'/') || str_starts_with($path,'//')) throw new RuntimeException('Invalid website configuration.');
        // A provider-wide lock covers all workers and the entire network operation.
        $key='donghua-web-discovery-'.$provider;
        $lock=Cache::lock($key.'-lock',60);
        if(!$lock->get()) throw new WebsiteCooldown('Website request already in progress.');
        $resource=$host.'/robots.txt';
        $delay=0;$reason=['kind'=>'normal','message'=>'Normal request spacing.'];
        try {
            if(Cache::has($key)) throw new WebsiteCooldown('Website discovery cooldown active.');
            $min=max(5,min(60,(int)config('importer.cooldown_min',5)));
            $max=max($min,min(60,(int)config('importer.cooldown_max',10)));
            $delay=random_int($min,$max);
            $robotsKey='donghua-web-robots-'.$host;
            $robots=Cache::get($robotsKey);
            $freshRobots=$robots===null;
            if($freshRobots) {
                $robots=$this->transport->document('https://'.$host.'/robots.txt','text/plain');
                Cache::put($robotsKey,$robots,600);
            }
            $required=RobotsPolicy::minimumDelay($robots,$path);
            if($required===null) {
                $delay=max($delay,60);
                $reason=['kind'=>'policy','message'=>'Robots policy is unavailable or does not permit this path.'];
                throw new RuntimeException($reason['message']);
            }
            $delay=max($delay,$required);
            if($required>$max)$reason=['kind'=>'crawl_delay','message'=>'Source specifies a longer crawl delay.'];
            // When robots specifies a crawl delay, also observe it after fetching robots.
            if($freshRobots && $required>0) throw new WebsiteCooldown('Waiting after robots policy request.');
            $resource=$host.(parse_url($path,PHP_URL_PATH)?:'/');
            return [$image?$this->transport->image('https://'.$host.$path):$this->transport->document('https://'.$host.$path,'text/html'),$host];
        } catch(WebsiteHttpException $e) {
            $delay=max($delay,$e->backoffSeconds());
            $failure=new WebsiteHttpException($e->status,$e->retryAfter,$e->challenge,$resource);
            $reason=['kind'=>'http','status'=>$e->status,'resource'=>$resource,'challenge'=>$e->challenge,'message'=>$failure->getMessage()];
            throw $failure;
        } finally {
            if($delay>0){
                Cache::put($key,now()->timestamp+$delay,$delay);
                Cache::put($key.'-reason',$reason,$delay);
            }
            $lock->release();
        }
    }

    public function browse(string $provider,int $page): array
    {
        $path=config('importer.websites.'.$provider.'.catalog');
        if(!is_string($path)) throw new RuntimeException('Catalog index is not verified for this provider.');
        if($page<1||$page>100 || ($page>1&&!config('importer.websites.'.$provider.'.pagination'))) throw new RuntimeException('Invalid catalog page.');
        if($page>1 || config('importer.websites.'.$provider.'.pagination')) $path.='?'.http_build_query(['page'=>$page]+config('importer.websites.'.$provider.'.query',['order'=>'update']));
        [$html,$host]=$this->fetch($provider,$path);
        return $this->parser->titles($html,$host);
    }

    public function details(string $provider,string $slug): array
    {
        $path=$this->seriesPath($provider,$slug);
        [$html,$host]=$this->fetch($provider,$path);
        return (new AnimeDetailsParser())->parse($html,$host);
    }

    public function poster(string $provider,string $path): string
    {
        if(str_starts_with($path,'https://')){
            $p=parse_url($path);$host=$p['host']??'';
            if($provider!=='donghua4k'||!in_array($host,['i0.wp.com','i1.wp.com','i2.wp.com','i3.wp.com'],true)||isset($p['user'])||isset($p['pass'])||isset($p['port'])||isset($p['fragment'])||!preg_match('~^/donghua4k\.net/[a-zA-Z0-9_./%\~-]+\.(?:jpg|jpeg|png|webp)$~iD',$p['path']??'')||str_contains(rawurldecode($p['path']),'..')||(isset($p['query'])&&!preg_match('/^resize=\d{1,4}(?:%2C|,)\d{1,4}$/iD',$p['query'])))throw new RuntimeException('Unsupported poster CDN.');
            return $this->fetch($provider,$p['path'].(isset($p['query'])?'?'.$p['query']:''),true,$host)[0];
        }
        if(!preg_match('~^/[a-zA-Z0-9_./%\~-]+\.(?:jpg|jpeg|png|webp)$~iD',$path)||str_contains(rawurldecode($path),'..')||str_starts_with($path,'//')) throw new RuntimeException('Unsupported poster path.');
        return $this->fetch($provider,$path,true)[0];
    }

    private function seriesPath(string $provider,string $slug): string
    {
        if(!preg_match('/^[a-z0-9][a-z0-9-]{0,150}$/D',$slug)||(in_array($slug,['anime','anime-list','list-mode','page','search','schedule','release-date','contact','privacy-policy','terms','dmca','login','register','about-us'],true)||preg_match('/-episode-[0-9]/i',$slug))) throw new RuntimeException('Invalid series identifier.');
        return config('importer.websites.'.$provider.'.series_prefix','/anime/').$slug.config('importer.websites.'.$provider.'.series_suffix','/');
    }

    public function series(string $provider,string $slug): array
    {
        [$html,$host]=$this->fetch($provider,$this->seriesPath($provider,$slug));
        return $this->parser->episodes($html,$host,$slug);
    }
}
