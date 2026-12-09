<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\AdPlacement;
use App\Services\Monetization\Analytics;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class MonetizationController extends Controller
{
    public function index(Request $r)
    {
        $v=$r->validate(['days'=>['nullable','in:7,30']]);$days=(int)($v['days']??7);
        return view('admin.monetization.index',Analytics::report($days)+['days'=>$days,'slots'=>AdPlacement::SLOTS,'ads'=>AdPlacement::all()->keyBy('placement')]);
    }
    public function update(Request $r,string $placement)
    {
        abort_unless(isset(AdPlacement::SLOTS[$placement]),404);
        $v=$r->validate(['enabled'=>['required','boolean'],'title'=>['nullable','string','max:120'],
            'image_url'=>['nullable','url:https','max:2048'],'target_url'=>['nullable','url:https','max:2048']]);
        foreach(['image_url','target_url'] as $field){
            if(!empty($v[$field])){$p=parse_url($v[$field]);if(!is_array($p)||isset($p['user'])||isset($p['pass']))throw ValidationException::withMessages([$field=>'Use a public HTTPS URL without credentials.']);}
        }
        if($v['enabled'] && (empty($v['title']) || empty($v['image_url']) || empty($v['target_url'])))throw ValidationException::withMessages(['enabled'=>'Add the sponsor title, banner image and destination before enabling.']);
        AdPlacement::updateOrCreate(['placement'=>$placement],$v);
        return back()->with('success','Advertisement placement saved.');
    }
}
