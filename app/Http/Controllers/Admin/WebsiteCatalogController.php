<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ImportCatalog;
use App\Services\Importer\{CatalogSnapshot,WebsiteCatalogCrawler};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WebsiteCatalogController extends Controller
{
    private function providers(): array { return array_intersect_key(CatalogSnapshot::PROVIDERS,config('importer.websites',[])); }

    public function index(Request $r,WebsiteCatalogCrawler $crawler)
    {
        $providers=$this->providers(); $provider=$r->query('provider','donghuastream');
        abort_unless(is_string($provider)&&isset($providers[$provider]),404);
        $q=$r->query('q',''); $q=is_string($q)?mb_substr(trim($q),0,100):'';
        $candidates=DB::table('import_website_candidates')->where('provider',$provider)
            ->when($q!=='',fn($b)=>$b->where('title','like','%'.$q.'%'))->orderBy('title')->orderBy('id')->paginate(30)->withQueryString();
        $catalogs=ImportCatalog::where('provider',$provider)->whereIn('external_key',$candidates->getCollection()->map(fn($row)=>'web:'.$row->slug))->with('anime')->get()->keyBy('external_key');
        $job=DB::table('import_website_crawls')->where('provider',$provider)->first();
        $available=$crawler->available($provider);
        return view('admin.importer.website-catalog',compact('providers','provider','q','candidates','catalogs','job','available'));
    }

    public function start(Request $r,WebsiteCatalogCrawler $crawler)
    {
        $d=$r->validate(['provider'=>['required',Rule::in(array_keys($this->providers()))],'pages'=>['required','integer','between:1,100']]);
        $ok=$crawler->start($d['provider'],(int)$d['pages'],$r->user()->id);
        return redirect()->route('admin.importer.website.catalog',['provider'=>$d['provider']])->with('success',$ok?'Catalog discovery queued.':'A catalog scan is already pending or running.');
    }

    public function cancel(Request $r,WebsiteCatalogCrawler $crawler)
    {
        $d=$r->validate(['provider'=>['required',Rule::in(array_keys($this->providers()))]]);
        $crawler->cancel($d['provider']);
        return redirect()->route('admin.importer.website.catalog',['provider'=>$d['provider']])->with('success','Pending catalog discovery cancelled.');
    }
}
