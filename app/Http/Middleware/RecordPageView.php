<?php
namespace App\Http\Middleware;
use App\Services\Monetization\Analytics;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RecordPageView
{
    public function handle(Request $r,Closure $next): Response
    {
        $response=$next($r);
        $key=$r->attributes->get('analytics.page');
        if(config('donghua.analytics_enabled') && is_array($key) && $r->isMethod('GET') && $response->getStatusCode()===200 && $r->routeIs('public.*')
            && !$r->attributes->get('seo.noindex',false) && !$r->user()?->canAccessAdmin()
            && !$r->headers->has('Purpose') && !$r->headers->has('Sec-Purpose')
            && !preg_match('/bot|crawl|spider|slurp|preview|headless|curl|wget/i',$r->userAgent()??'')
            && $r->userAgent()){
            try{Analytics::record($key[0],$key[1]);}catch(\Throwable){/* Analytics must not interrupt public delivery. */}
        }
        return $response;
    }
}
