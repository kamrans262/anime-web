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
            'to'=>['nullable','integer','between:1,100000','gte:from','required_with:from'],'return_to'=>['nullable','in:review']]);
        if((isset($d['from'])||isset($d['to']))&&!isset($d['season'])) throw ValidationException::withMessages(['season'=>'Select a source season for an episode range.']);
        $ok=$scanner->start($catalog,$r->user()->id,isset($d['season'])?(int)$d['season']:null,isset($d['from'])?(int)$d['from']:null,isset($d['to'])?(int)$d['to']:null);
        return redirect()->route(($d['return_to']??null)==='review'?'admin.importer.review':'admin.importer.website.media',$catalog)->with('success',$ok?'Authorized candidate discovery queued.':'A media scan is already pending or running.');
    }

    public function status(ImportCatalog $catalog)
    {
        abort_unless(str_starts_with($catalog->external_key,'web:'),404);
        $job=DB::table('import_website_media_scans')->where('catalog_id',$catalog->id)->first();
        $counts=[];
        foreach($catalog->payload['seasons'] as $season) foreach($season['episodes'] as $episode)
            $counts[$season['number'].':'.$episode['number']]=count($episode['sources']??[]);
        $states=[];
        if($job) foreach(json_decode($job->items,true,32,JSON_THROW_ON_ERROR) as $index=>$item)
            $states[$item['season'].':'.$item['number']]=$index<$job->processed?'Checked':($job->status==='pending'?'Queued':'Not checked');
        return response()->json(['status'=>$job?->status??'idle','processed'=>$job?->processed??0,'total'=>$job?->total??0,
            'found'=>$job?->found??0,'added'=>$job?->added??0,'empty'=>$job?->empty??0,'counts'=>$counts,'states'=>$states])
            ->header('Cache-Control','private, no-store');
    }

    public function cancel(Request $r,ImportCatalog $catalog,WebsiteMediaScanner $scanner)
    {
        $scanner->cancel($catalog);
        return redirect()->route($r->input('return_to')==='review'?'admin.importer.review':'admin.importer.website.media',$catalog)->with('success','Pending media discovery cancelled.');
    }
}
