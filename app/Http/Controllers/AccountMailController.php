<?php
namespace App\Http\Controllers;

use App\Services\Members\{Accounts,AccountMail};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AccountMailController extends Controller
{
    public function forgot(){abort_unless(AccountMail::enabled(),404);return view('member.recovery',['reset'=>false]);}
    public function send(Request $r)
    {
        $v=$r->validate(['email'=>['required','email','max:254']]);AccountMail::requestReset($v['email']);
        return back()->with('success','If this email belongs to an eligible account, a reset link will be sent.');
    }
    public function resetForm(Request $r,string $token)
    {
        abort_unless(AccountMail::enabled(),404);
        return view('member.recovery',['reset'=>true,'token'=>$token,'email'=>is_string($r->query('email'))?$r->query('email'):'']);
    }
    public function reset(Request $r)
    {
        AccountMail::reset($r->validate(['email'=>['required','email','max:254'],'token'=>['required','string','max:255'],'password'=>[...Accounts::passwordRules(),'confirmed'],'password_confirmation'=>['required','string']]));
        Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();
        return redirect()->route('member.login')->with('success','Password reset. Sign in again.');
    }
    public function verify(int $id,string $hash)
    {
        AccountMail::verify($id,$hash);
        return redirect()->route('member.login')->with('success','Email verified. You can sign in.');
    }
    public function resend(Request $r)
    {
        abort_unless(AccountMail::enabled(),404);AccountMail::sendVerification($r->user());
        return back()->with('success','Verification email requested.');
    }
}
