<?php
namespace App\Services\Catalog;

final class GenreNames
{
    public static function name(string $name): string
    {
        $name=trim(preg_replace('/\s+/u',' ',$name)??'');
        // Ratings appended to genre links are not taxonomy: Martial Arts7.87, Sci-Fi 8.08.
        $name=trim(preg_replace('/\s*(?:10\.0{1,2}|[0-9]\.[0-9]{1,2})(?:\s*\/\s*10)?$/u','',$name)??'');
        return preg_match('/[\p{L}]/u',$name)?$name:'';
    }

    public static function clean(array $names): array
    {
        $result=[];
        foreach($names as $name){
            $name=self::name((string)$name);
            if($name!=='')$result[mb_strtolower($name)]??=$name;
        }
        return array_values($result);
    }

    /** Only clean labeled genre lists in our generated metadata summaries, not editorial prose. */
    public static function cleanDescription(?string $text): ?string
    {
        if(!$text||!preg_match('/\b(?:First reported release|Release year|Animation studio|Studio|Network):/i',$text))return $text;
        return preg_replace_callback('/(?:^|(?<=\s))Genres:\s*(.*?)(?=\.(?:\s|$)|$)/iu',function($m){
            $names=self::clean(preg_split('/[,;|]/u',$m[1]));
            return $names?'Genres: '.implode(', ',$names):'Genres:';
        },$text)??$text;
    }
}
