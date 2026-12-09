<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EpisodeSource;
use App\Services\Importer\SourceHealth;
use Illuminate\Support\Facades\DB;

class SourceHealthController extends Controller
{
    public function index()
    {
        $sources=EpisodeSource::where('rights_confirmed',true)->with('episode.season.anime')->orderByDesc('id')->paginate(30);
        $checks=DB::table('import_source_checks')->whereIn('episode_source_id',$sources->pluck('id'))->get()->keyBy('episode_source_id');
        return view('admin.importer.health',compact('sources','checks'));
    }

    public function check(EpisodeSource $source,SourceHealth $health)
    {
        abort_unless($source->rights_confirmed,403);
        $status=$health->check($source);
        return redirect()->route('admin.importer.health')->with('success','Provider metadata check: '.str_replace('_',' ',$status).'. Playback and reuse rights must be independently verified.');
    }
}
