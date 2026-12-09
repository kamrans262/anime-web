<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\{Anime,Article};
use App\Services\Catalog\Media;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EditorialController extends Controller
{
    public function index(Request $r)
    {
        $v=$r->validate(['anime_id'=>['nullable','integer','exists:animes,id'],'kind'=>['nullable',Rule::in(array_keys(Article::KINDS))]]);
        $items=Article::with('anime')->when($v['anime_id']??null,fn($q,$id)=>$q->where('anime_id',$id))->when($v['kind']??null,fn($q,$kind)=>$q->where('kind',$kind))->latest('id')->paginate(25)->withQueryString();
        return view('admin.editorial.index',['items'=>$items,'animes'=>Anime::orderBy('title')->get(['id','title']),'kinds'=>Article::KINDS]);
    }
    public function form(Request $r,?Article $article=null)
    {
        return view('admin.editorial.form',['article'=>$article,'animes'=>Anime::orderBy('title')->get(['id','title']),'kinds'=>Article::KINDS,'selectedAnime'=>$article?->anime_id ?? $r->integer('anime_id')]);
    }
    public function save(Request $r,?Article $article=null)
    {
        $d=$r->validate([
            'anime_id'=>['required','integer','exists:animes,id'],'kind'=>['required',Rule::in(array_keys(Article::KINDS))],
            'title'=>['required','string','max:200'],'summary'=>['required','string','max:1000'],'body'=>['required','string','max:60000'],
            'is_published'=>['nullable','boolean'],'seo_title'=>['nullable','string','max:160'],'seo_description'=>['nullable','string','max:320'],
            ...Media::rules('image_url'),
        ]);
        // Preserve public URLs. Moving or changing the content category is not allowed after creation.
        if($article && ((int)$d['anime_id']!== (int)$article->anime_id || $d['kind']!==$article->kind)){
            throw \Illuminate\Validation\ValidationException::withMessages(['kind'=>'Anime and category cannot change after creation.']);
        }
        $d['image_url']=Media::save($r,'image_url');
        $d['is_published']=$r->boolean('is_published');
        $d['published_at']=$article?->published_at ?? ($d['is_published']?now():null);
        $record=$article ?? new Article();
        if(!$record->exists){
            $base=Str::limit(Str::slug($d['title']) ?: 'article',170,'');$slug=$base;$i=2;
            while(Article::where('anime_id',$d['anime_id'])->where('kind',$d['kind'])->where('slug',$slug)->exists())$slug=$base.'-'.$i++;
            $d['slug']=$slug;
        }
        $record->fill(collect($d)->only($record->getFillable())->all())->save();
        return redirect()->route('admin.content.index',['anime_id'=>$record->anime_id])->with('success','Content saved.');
    }
}
