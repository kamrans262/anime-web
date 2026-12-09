<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Models\{Anime,User,NotificationEvent};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class NotificationController extends Controller
{
    public function index()
    {
        $events=NotificationEvent::with('anime')->withCount('recipients')->latest('id')->paginate(25);
        return view('admin.notifications.index',['events'=>$events,'animes'=>Anime::published()->orderBy('title')->get(['id','title'])]);
    }
    public function store(Request $r)
    {
        $v=$r->validate(['title'=>['required','string','max:160'],'body'=>['required','string','max:500'],
            'anime_id'=>['nullable','integer',Rule::exists('animes','id')->where('is_published',true)],'confirm'=>['accepted']]);
        NotificationEvent::create(['kind'=>'announcement','anime_id'=>$v['anime_id']??null,'title'=>$v['title'],'body'=>$v['body'],'recipient_max_id'=>User::max('id')??0]);
        return back()->with('success','Announcement queued for members who opted in.');
    }
}
