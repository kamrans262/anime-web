<?php
namespace App\Http\Controllers\Api\V1;
use App\Http\Controllers\Controller;
use App\Models\UserDevice;
use App\Services\Notifications\Inbox;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function index(Request $r)
    {
        $v=$r->validate(['per_page'=>['nullable','integer','between:1,50']]);
        $items=Inbox::items($r->user(),$v['per_page']??20)->through(fn($n)=>Inbox::data($n));
        return response()->json($items->toArray()+['unread_count'=>Inbox::unread($r->user())]);
    }
    public function read(Request $r,int $id){Inbox::read($r->user(),$id);return response()->noContent();}
    public function readAll(Request $r){Inbox::readAll($r->user());return response()->noContent();}
    public function preferences(Request $r){return response()->json(['data'=>Inbox::preferences($r->user())]);}
    public function updatePreferences(Request $r){return response()->json(['data'=>Inbox::setPreferences($r->user(),$r->validate(Inbox::rules()))]);}
    public function device(Request $r)
    {
        $v=$r->validate(['registration_token'=>['required','string','min:20','max:4096','regex:/^[A-Za-z0-9_:\-]+$/D'],'platform'=>['required','in:android,ios']]);
        Inbox::registerDevice($r->attributes->get('member_token'),$v['registration_token'],$v['platform']);
        return response()->json(['data'=>['registered'=>true,'push_configured'=>(bool)config('donghua.fcm_enabled')]]);
    }
    public function removeDevice(Request $r)
    {
        UserDevice::where('mobile_token_id',$r->attributes->get('member_token')->id)->delete();return response()->noContent();
    }
}
