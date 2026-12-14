<?php
namespace App\Services\Catalog;

use App\Models\Genre;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CatalogGenreCleanup
{
    public function run(bool $apply): array
    {
        $merged=0;$links=0;$texts=0;
        Genre::query()->orderBy('id')->chunkById(100,function($rows)use($apply,&$merged,&$links){
            foreach($rows as $row){
                $name=GenreNames::name($row->name);
                if($name===''||$name===$row->name)continue;
                $merged++;
                if(!$apply){$links+=DB::table('anime_genre')->where('genre_id',$row->id)->count();continue;}
                DB::transaction(function()use($row,$name,&$links){
                    $old=Genre::whereKey($row->id)->lockForUpdate()->first();
                    if(!$old)return;
                    $target=Genre::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->whereKeyNot($old->id)->first();
                    if(!$target){
                        $base=Str::limit(Str::slug($name)?:'genre',180,'');$slug=$base;$i=2;
                        while(Genre::where('slug',$slug)->whereKeyNot($old->id)->exists())$slug=$base.'-'.$i++;
                        $old->update(['name'=>$name,'slug'=>$slug]);
                        $links+=DB::table('anime_genre')->where('genre_id',$old->id)->count();
                        return;
                    }
                    DB::table('anime_genre')->where('genre_id',$old->id)->orderBy('anime_id')->chunkById(500,function($associations)use($target,&$links){
                        DB::table('anime_genre')->insertOrIgnore($associations->map(fn($a)=>['anime_id'=>$a->anime_id,'genre_id'=>$target->id])->all());
                        $links+=$associations->count();
                    },'anime_id');
                    DB::table('anime_genre')->where('genre_id',$old->id)->delete();
                    $old->delete();
                },3);
            }
        });
        // The season importer sometimes copies the anime synopsis. Repair those copies and SEO descriptions too.
        foreach(['animes','seasons','episodes'] as $table){
            DB::table($table)->where(fn($q)=>$q->where('description','like','%Genres:%')->orWhere('seo_description','like','%Genres:%'))
                ->select('id','description','seo_description')->chunkById(100,function($rows)use($apply,$table,&$texts){
                    foreach($rows as $row){
                        $updates=[];
                        foreach(['description','seo_description'] as $key){
                            $clean=GenreNames::cleanDescription($row->{$key});
                            if($clean!==$row->{$key})$updates[$key]=$clean;
                        }
                        if(!$updates)continue;
                        $texts++;
                        if($apply)DB::table($table)->where('id',$row->id)->update($updates+['updated_at'=>now()]);
                    }
                });
        }
        return ['genres'=>$merged,'associations'=>$links,'records'=>$texts];
    }
}
