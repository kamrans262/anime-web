<?php
namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Members\Accounts;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function register(Request $r)
    {
        $r->merge(['email'=>strtolower(is_string($r->input('email'))?$r->input('email'):'')]);
        $v=$r->validate(Accounts::registerRules()+['device_name'=>['required','string','max:100']]);
        $u=Accounts::create($v);
        return response()->json(['data'=>Accounts::token($u,$v['device_name'])],201);
    }
    public function login(Request $r)
    {
        $v=$r->validate(['email'=>['required','email','max:254'],'password'=>['required','string','max:72'],'device_name'=>['required','string','max:100']]);
        $u=Accounts::login($v['email'],$v['password']);
        return response()->json(['data'=>Accounts::token($u,$v['device_name'])]);
    }
    public function me(Request $r){return response()->json(['data'=>Accounts::data($r->user())]);}
    public function update(Request $r)
    {
        $v=$r->validate(['name'=>['required','string','max:100']]);$r->user()->update($v);
        return response()->json(['data'=>Accounts::data($r->user())]);
    }
    public function logout(Request $r){$r->attributes->get('member_token')->delete();return response()->noContent();}
    public function password(Request $r)
    {
        $v=$r->validate(['current_password'=>['required','string','max:72'],'password'=>[...Accounts::passwordRules(),'confirmed']]);
        Accounts::changePassword($r->user(),$v['current_password'],$v['password']);
        return response()->json(['message'=>'Password changed. Sign in again.']);
    }
}
