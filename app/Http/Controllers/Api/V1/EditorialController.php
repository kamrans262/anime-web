<?php
namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Services\Catalog\{PublicUrls,Media,SeoDefaults};
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EditorialController extends Controller
{
    private function data(Article $a,bool $full=false): array
    {
        return ['id'=>$a->id,'anime_id'=>$a->anime_id,'anime_title'=>$a->anime->title,'kind'=>$a->kind,'slug'=>$a->slug,
            'title'=>$a->title,'summary'=>$a->summary,'image_url'=>Media::publicUrl($a->image_url),'published_at'=>$a->published_at->toISOString(),
            'web_url'=>PublicUrls::article($a),'seo'=>SeoDefaults::metadata($a,$a->title,$a->summary)]+($full?['body'=>$a->body]:[]);
    }
    public function index(Request $r)
    {
        $v=$r->validate(['anime_id'=>['nullable','integer','min:1'],'kind'=>['nullable',Rule::in(array_keys(Article::KINDS))],'per_page'=>['nullable','integer','between:1,50']]);
        $items=Article::published()->with('anime')->when($v['anime_id']??null,fn($q,$id)=>$q->where('anime_id',$id))->when($v['kind']??null,fn($q,$kind)=>$q->where('kind',$kind))->latest('published_at')->orderByDesc('id')->paginate($v['per_page']??20)->withQueryString();
        return response()->json($items->through(fn($a)=>$this->data($a)));
    }
    public function show(int $id)
    {
        $a=Article::published()->with('anime')->findOrFail($id);
        return response()->json(['data'=>$this->data($a,true)]);
    }
}
