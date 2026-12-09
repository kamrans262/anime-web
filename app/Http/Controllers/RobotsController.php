<?php
namespace App\Http\Controllers;

use App\Services\Catalog\{PublicSeo,PublicUrls};
use Illuminate\Http\Request;

class RobotsController extends Controller
{
    public function __invoke(Request $r)
    {
        $text="User-agent: *\nDisallow:\n";
        if(PublicSeo::enabled() && strtolower($r->getHost())===strtolower(trim((string)config('seo.public_host'))))$text.="Sitemap: ".PublicUrls::route('sitemap.index')."\n";
        return response($text,200,['Content-Type'=>'text/plain; charset=UTF-8','Cache-Control'=>'public, max-age=300']);
    }
}
