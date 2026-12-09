<?php
namespace App\Http\Controllers;

use App\Services\Members\{Accounts,Library,AccountMail};
use App\Models\Anime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class MemberController extends Controller
{
    public function loginForm(Request $r)
    {
        if($r->user()?->isMemberActive())return redirect()->route('member.account');
        return view('member.auth',['register'=>false]);
    }
    public function registerForm(Request $r)
    {
        abort_unless(AccountMail::registrationOpen(),403,'Registration is currently closed.');
        if($r->user()?->isMemberActive())return redirect()->route('member.account');
        return view('member.auth',['register'=>true]);
    }
    public function register(Request $r)
    {
        abort_unless(AccountMail::registrationOpen(),403,'Registration is currently closed.');
        if($r->user()?->canAccessAdmin())abort(403);
        $r->merge(['email'=>strtolower(is_string($r->input('email'))?$r->input('email'):'')]);
        $u=Accounts::create($r->validate(Accounts::registerRules()));
        Auth::login($u);$r->session()->regenerate();AccountMail::sendVerification($u);
        return redirect()->route('member.account');
    }
    public function login(Request $r)
    {
        if($r->user()?->canAccessAdmin())abort(403);
        $v=$r->validate(['email'=>['required','email','max:254'],'password'=>['required','string','max:72']]);
        Auth::login(Accounts::login($v['email'],$v['password']));$r->session()->regenerate();
        return redirect()->route('member.account');
    }
    public function logout(Request $r)
    {
        Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();
        return redirect()->route('public.home');
    }
    public function account(Request $r)
    {
        return view('member.account',['member'=>$r->user()]);
    }
    public function update(Request $r)
    {
        $r->user()->update($r->validate(['name'=>['required','string','max:100']]));
        return back()->with('success','Profile updated.');
    }
    public function password(Request $r)
    {
        $v=$r->validate(['current_password'=>['required','string','max:72'],'password'=>[...Accounts::passwordRules(),'confirmed']]);
        Accounts::changePassword($r->user(),$v['current_password'],$v['password']);
        Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();
        return redirect()->route('member.login')->with('success','Password changed. Sign in again.');
    }
    public function library(Request $r,string $kind)
    {
        abort_unless(in_array($kind,['bookmarks','follows','history'],true),404);
        $items=$kind==='history'?Library::history($r->user()):Library::list($r->user(),$kind);
        return view('member.library',compact('items','kind'));
    }
    public function bookmark(Request $r,int $id)
    {
        $v=$r->validate(['enabled'=>['required','boolean']]);
        if($v['enabled'])Library::add($r->user(),'bookmarks',$id);else Library::remove($r->user(),'bookmarks',$id);
        return back()->with('success',$v['enabled']?'Bookmark saved.':'Bookmark removed.');
    }
    public function follow(Request $r,int $id)
    {
        $v=$r->validate(['enabled'=>['required','boolean']]);
        if($v['enabled'])Library::add($r->user(),'follows',$id);else Library::remove($r->user(),'follows',$id);
        return back()->with('success',$v['enabled']?'Following anime.':'Unfollowed anime.');
    }
    public function progress(Request $r,int $id)
    {
        Library::progress($r->user(),$id,$r->validate(Library::progressRules()));
        return back()->with('success','Watch history updated.');
    }
    public function removeHistory(Request $r,int $id)
    {
        Library::removeHistory($r->user(),$id);return back()->with('success','Episode removed from history.');
    }
    public function rating(Request $r,int $id)
    {
        $v=$r->validate(['score'=>['required','integer','between:1,5']]);Library::rating($r->user(),$id,$v['score']);
        return back()->with('success','Rating saved.');
    }
    public function removeRating(Request $r,int $id)
    {
        Library::removeRating($r->user(),$id);return back()->with('success','Rating removed.');
    }
    public function importBookmarks(Request $r)
    {
        $v=$r->validate(['slugs'=>['required','array','max:100'],'slugs.*'=>['required','string','max:200']]);
        $ids=Anime::published()->whereIn('slug',$v['slugs'])->pluck('id');
        foreach($ids as $id)Library::add($r->user(),'bookmarks',$id);
        return response()->json(['data'=>['imported'=>$ids->count()]]);
    }
}
