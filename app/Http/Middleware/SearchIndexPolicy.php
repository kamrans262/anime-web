<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SearchIndexPolicy
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $host = strtolower($request->getHost());
        $publicHost = strtolower(trim((string) config('seo.public_host')));
        $indexable = config('seo.indexing_enabled')
            && $publicHost !== ''
            && $host === $publicHost
            && ! str_ends_with($host, '.hostingersite.com')
            && $request->routeIs('public.*')
            && $response->getStatusCode() === 200;

        if (! $indexable) {
            $response->headers->set('X-Robots-Tag', 'noindex, follow');
        }

        if ($request->is('admin', 'admin/*')) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }

        return $response;
    }
}
