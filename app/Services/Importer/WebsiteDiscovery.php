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

    private function fetch(string $provider,string $path): array
    {
        if(!$this->enabled($provider)) throw new RuntimeException('Website discovery is disabled.');
        $host=config('importer.websites.'.$provider.'.host');
        if(!is_string($host) || !str_starts_with($path,'/') || str_starts_with($path,'//')) throw new RuntimeException('Invalid website configuration.');
        // One document request per minute per provider, globally, including failures.
        if(!Cache::add('donghua-web-discovery-'.$provider,now()->timestamp+60,60)) throw new WebsiteCooldown('Website discovery cooldown active.');
        $robots=Cache::remember('donghua-web-robots-'.$host,600,fn()=>$this->transport->document('https://'.$host.'/robots.txt','text/plain'));
        if(!RobotsPolicy::allows($robots,$path)) throw new RuntimeException('Robots policy is unavailable or does not permit this path.');
        return [$this->transport->document('https://'.$host.$path,'text/html'),$host];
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

    public function series(string $provider,string $slug): array
    {
        if(!preg_match('/^[a-z0-9][a-z0-9-]{0,150}$/D',$slug)||(in_array($slug,['anime','anime-list','list-mode','page','search','schedule','release-date','contact','privacy-policy','terms','dmca','login','register','about-us'],true)||preg_match('/-episode-[0-9]/i',$slug))) throw new RuntimeException('Invalid series identifier.');
        $path=config('importer.websites.'.$provider.'.series_prefix','/anime/').$slug.config('importer.websites.'.$provider.'.series_suffix','/');
        [$html,$host]=$this->fetch($provider,$path);
        return $this->parser->episodes($html,$host,$slug);
    }
}
