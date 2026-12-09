<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ImportCatalog;
use App\Services\Importer\{WebsiteDiscovery,WebsiteMediaScanner};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class WebsiteMediaController extends Controller
{
    public function index(ImportCatalog $catalog,WebsiteMediaScanner $scanner)
    {
        abort_unless(str_starts_with($catalog->external_key,'web:'),404);
        $job=DB::table('import_website_media_scans')->where('catalog_id',$catalog->id)->first();
        $eligible=count($scanner->eligible($catalog));$enabled=WebsiteDiscovery::mediaPermitted($catalog->provider);
        return view('admin.importer.website-media',compact('catalog','job','eligible','enabled'));
    }

    public function start(Request $r,ImportCatalog $catalog,WebsiteMediaScanner $scanner)
    {
        abort_unless(str_starts_with($catalog->external_key,'web:'),404);
        $d=$r->validate(['confirmed'=>['accepted'],'season'=>['nullable','integer','between:1,999'],
            'from'=>['nullable','integer','between:1,100000','required_with:to'],
            'to'=>['nullable','integer','between:1,100000','gte:from','required_with:from']]);
        if((isset($d['from'])||isset($d['to']))&&!isset($d['season'])) throw ValidationException::withMessages(['season'=>'Select a source season for an episode range.']);
        $ok=$scanner->start($catalog,$r->user()->id,isset($d['season'])?(int)$d['season']:null,isset($d['from'])?(int)$d['from']:null,isset($d['to'])?(int)$d['to']:null);
        return redirect()->route('admin.importer.website.media',$catalog)->with('success',$ok?'Authorized candidate discovery queued.':'A media scan is already pending or running.');
    }

    public function cancel(ImportCatalog $catalog,WebsiteMediaScanner $scanner)
    {
        $scanner->cancel($catalog);
        return redirect()->route('admin.importer.website.media',$catalog)->with('success','Pending media discovery cancelled.');
    }
}
