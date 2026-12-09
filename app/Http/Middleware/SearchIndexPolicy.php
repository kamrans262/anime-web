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
        if (!PublicSeo::mayIndex($request) || $response->getStatusCode()!==200) $response->headers->set('X-Robots-Tag','noindex, follow');
        if ($request->is('admin','admin/*')) $response->headers->set('Cache-Control','private, no-store');
        return $response;
    }
}
