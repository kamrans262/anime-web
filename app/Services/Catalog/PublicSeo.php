<?php
namespace App\Services\Catalog;

use Illuminate\Http\Request;

final class PublicSeo
{
    public static function enabled(): bool
    {
        $host=strtolower(trim((string)config('seo.public_host')));
        $url=parse_url((string)config('app.url'));
        return config('seo.indexing_enabled') && $host!=='' && !str_ends_with($host,'.hostingersite.com')
            && ($url['scheme']??'')==='https' && strtolower($url['host']??'')===$host;
    }
    public static function mayIndex(Request $r): bool
    {
        return self::enabled() && strtolower($r->getHost())===strtolower(trim((string)config('seo.public_host')))
            && $r->routeIs('public.*') && !$r->attributes->get('seo.noindex',false)
            && count(array_diff(array_keys($r->query()),['page']))===0
            && (!$r->query->has('page') || ($r->routeIs('public.catalog','public.genre','public.ongoing','public.completed','public.movies','public.season','public.articles','public.article-kind') && is_string($r->query('page')) && preg_match('/^(?:[2-9]|[1-9][0-9]+)$/D',$r->query('page'))));
    }
    public static function breadcrumbs(array $crumbs): array
    {
        $items=[];foreach($crumbs as $name=>$url)$items[]=['@type'=>'ListItem','position'=>count($items)+1,'name'=>$name,'item'=>$url];
        return ['@type'=>'BreadcrumbList','itemListElement'=>$items];
    }
}
