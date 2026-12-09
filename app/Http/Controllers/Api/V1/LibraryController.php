<?php
namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Members\Library;
use Illuminate\Http\Request;

class LibraryController extends Controller
{
    private function limit(Request $r): int {return (int)($r->validate(['per_page'=>['nullable','integer','between:1,50']])['per_page']??20);}
    public function bookmarks(Request $r){return response()->json(Library::list($r->user(),'bookmarks',$this->limit($r))->through(fn($a)=>Library::animeData($a)));}
    public function follows(Request $r){return response()->json(Library::list($r->user(),'follows',$this->limit($r))->through(fn($a)=>Library::animeData($a)));}
    public function addBookmark(Request $r,int $id){Library::add($r->user(),'bookmarks',$id);return response()->json(['data'=>['bookmarked'=>true]]);}
    public function removeBookmark(Request $r,int $id){Library::remove($r->user(),'bookmarks',$id);return response()->noContent();}
    public function addFollow(Request $r,int $id){Library::add($r->user(),'follows',$id);return response()->json(['data'=>['following'=>true]]);}
    public function removeFollow(Request $r,int $id){Library::remove($r->user(),'follows',$id);return response()->noContent();}
    public function history(Request $r){return response()->json(Library::history($r->user(),$this->limit($r))->through(fn($e)=>Library::historyData($e)));}
    public function progress(Request $r,int $id){Library::progress($r->user(),$id,$r->validate(Library::progressRules()));return response()->noContent();}
    public function removeHistory(Request $r,int $id){Library::removeHistory($r->user(),$id);return response()->noContent();}
    public function rating(Request $r,int $id){$v=$r->validate(['score'=>['required','integer','between:1,5']]);return response()->json(['data'=>Library::rating($r->user(),$id,$v['score'])]);}
    public function removeRating(Request $r,int $id){Library::removeRating($r->user(),$id);return response()->noContent();}
    public function state(Request $r,int $id){return response()->json(['data'=>Library::animeState($r->user(),$id)]);}
}
