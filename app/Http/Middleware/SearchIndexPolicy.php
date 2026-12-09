<?php
namespace App\Http\Middleware;

use App\Services\Catalog\PublicSeo;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SearchIndexPolicy
{
    public function handle(Request $request, Closure $next): Response
    {
        $response=$next($request);
        if (!$request->routeIs('robots','sitemap.*') && (!PublicSeo::mayIndex($request) || $response->getStatusCode()!==200)) $response->headers->set('X-Robots-Tag','noindex, follow');
        if ($request->is('admin','admin/*','account','account/*','login','register','logout','bookmarks','api/v1/notifications','api/v1/notifications/*','api/v1/notification-preferences','api/v1/devices','api/v1/auth/*','api/v1/me','api/v1/bookmarks','api/v1/bookmarks/*','api/v1/follows','api/v1/watch-history','api/v1/watch-history/*','api/v1/animes/*/my-state','api/v1/animes/*/follow','api/v1/animes/*/rating') || (!$request->is('api/*') && $request->user())) $response->headers->set('Cache-Control','private, no-store');
        // SSR forms include session-bound CSRF tokens, even for visitors. Never share HTML caches.
        if($request->routeIs('public.*','member.*','password.*','verification.*','site.*'))$response->headers->set('Cache-Control','private, no-store');
        $response->headers->set('X-Content-Type-Options','nosniff');
        $response->headers->set('Referrer-Policy',$request->routeIs('password.*','verification.*')?'no-referrer':'strict-origin-when-cross-origin');
        $response->headers->set('X-Frame-Options','SAMEORIGIN');
        return $response;
    }
}
