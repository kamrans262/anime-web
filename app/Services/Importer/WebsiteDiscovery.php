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
            in_array($provider,['donghuastream','animexin','anime4i','lucifer','animecube'],true);
    }

    private function fetch(string $provider,string $path): array
    {
        if(!$this->enabled($provider)) throw new RuntimeException('Website discovery is disabled.');
        $host=config('importer.websites.'.$provider.'.host');
        if(!is_string($host) || !str_starts_with($path,'/') || str_starts_with($path,'//')) throw new RuntimeException('Invalid website configuration.');
        // One document request per minute per provider, globally, including failures.
        if(!Cache::add('donghua-web-discovery-'.$provider,1,60)) throw new RuntimeException('Website discovery cooldown active.');
        $robots=Cache::remember('donghua-web-robots-'.$host,600,fn()=>$this->transport->document('https://'.$host.'/robots.txt','text/plain'));
        if(!RobotsPolicy::allows($robots,$path)) throw new RuntimeException('Robots policy is unavailable or does not permit this path.');
        return [$this->transport->document('https://'.$host.$path,'text/html'),$host];
    }

    public function browse(string $provider,int $page): array
    {
        $path=config('importer.websites.'.$provider.'.catalog');
        if(!is_string($path)) throw new RuntimeException('Catalog index is not verified for this provider.');
        if($page<1||$page>100 || ($page>1&&!config('importer.websites.'.$provider.'.pagination'))) throw new RuntimeException('Invalid catalog page.');
        if($page>1 || config('importer.websites.'.$provider.'.pagination')) $path.='?'.http_build_query(['page'=>$page,'order'=>'update']);
        [$html,$host]=$this->fetch($provider,$path);
        return $this->parser->titles($html,$host);
    }

    public function series(string $provider,string $slug): array
    {
        if(!preg_match('/^[a-z0-9][a-z0-9-]{0,150}$/D',$slug)||in_array($slug,['list-mode','page','search'],true)) throw new RuntimeException('Invalid series identifier.');
        $path=($provider==='animexin'?'/':'/anime/').$slug.(in_array($provider,['anime4i','animecube'],true)?'':'/');
        [$html,$host]=$this->fetch($provider,$path);
        return $this->parser->episodes($html,$host,$slug);
    }
}
