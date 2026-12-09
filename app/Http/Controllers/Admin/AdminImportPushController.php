<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminImportPushDevice;
use App\Services\Importer\AdminImportPush;
use Illuminate\Http\Request;

class AdminImportPushController extends Controller
{
    public function index(Request $r)
    {
        $registered=AdminImportPushDevice::where('user_id',$r->user()->id)->where('session_hash',AdminImportPush::sessionHash($r->session()->getId()))->exists();
        return view('admin.importer.push',['enabled'=>AdminImportPush::enabled(),'registered'=>$registered,
            'firebaseConfig'=>AdminImportPush::webConfig(),'vapidKey'=>config('importer.firebase_web.vapidKey'),'sdk'=>AdminImportPush::SDK]);
    }

    public function register(Request $r,AdminImportPush $push)
    {
        abort_unless(AdminImportPush::enabled(),403);
        $d=$r->validate(['token'=>['required','string','min:16','max:4096','regex:/^[A-Za-z0-9:_.-]+$/D']]);
        $push->register($r->user(),$r->session()->getId(),$d['token']);
        return response()->json(['registered'=>true]);
    }

    public function revoke(Request $r)
    {
        AdminImportPush::revoke($r->session()->getId());
        return response()->json(['registered'=>false]);
    }

    public function worker()
    {
        abort_unless(AdminImportPush::enabled(),404);
        $sdk=AdminImportPush::SDK;
        $json=json_encode(AdminImportPush::webConfig(),JSON_THROW_ON_ERROR|JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT);
        // No fetch handler, cache, content interception or private application data.
        $script="importScripts('https://www.gstatic.com/firebasejs/$sdk/firebase-app-compat.js','https://www.gstatic.com/firebasejs/$sdk/firebase-messaging-compat.js');\n".
            "firebase.initializeApp($json); firebase.messaging();\n";
        return response($script,200,['Content-Type'=>'application/javascript; charset=utf-8','Cache-Control'=>'private, no-store']);
    }
}
