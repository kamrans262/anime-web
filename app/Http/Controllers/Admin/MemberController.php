<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{User,MobileToken};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MemberController extends Controller
{
    public function index(Request $r)
    {
        $v=$r->validate(['q'=>['nullable','string','max:100']]);
        $q=$v['q']??'';
        $members=User::where('role','member')->when($q!=='',fn($b)=>$b->where(fn($x)=>$x->where('name','like','%'.$q.'%')->orWhere('email','like','%'.$q.'%')))
            ->latest('id')->paginate(25)->withQueryString();
        return view('admin.members.index',compact('members','q'));
    }
    public function status(Request $r,User $user)
    {
        abort_unless($user->role==='member',404);
        $v=$r->validate(['is_active'=>['required','boolean']]);
        DB::transaction(function()use($user,$v){
            $member=User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            abort_unless($member->role==='member',404);
            $member->forceFill(['is_active'=>$v['is_active']])->save();
            if(!$v['is_active']){
                MobileToken::where('user_id',$member->id)->delete();
                DB::table('sessions')->where('user_id',$member->id)->delete();
            }
        });
        return back()->with('success',$v['is_active']?'Member activated.':'Member suspended.');
    }
}
