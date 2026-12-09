<?php
namespace App\Http\Controllers;
use App\Services\Notifications\Inbox;
use Illuminate\Http\Request;

class MemberNotificationController extends Controller
{
    public function index(Request $r){return view('member.notifications',['items'=>Inbox::items($r->user()),'unread'=>Inbox::unread($r->user()),'preferences'=>Inbox::preferences($r->user())]);}
    public function read(Request $r,int $id){Inbox::read($r->user(),$id);return back();}
    public function readAll(Request $r){Inbox::readAll($r->user());return back();}
    public function preferences(Request $r){Inbox::setPreferences($r->user(),$r->validate(Inbox::rules()));return back()->with('success','Notification preferences saved.');}
}
