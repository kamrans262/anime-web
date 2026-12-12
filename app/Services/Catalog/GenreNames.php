<?php
namespace App\Services\Catalog;

final class GenreNames
{
    public static function clean(array $names): array
    {
        $result=[];
        foreach($names as $name){
            $name=trim(preg_replace('/\s*(?:10\.0{1,2}|[0-9]\.[0-9]{1,2})$/u','',trim((string)$name))??'');
            if($name!==''&&!preg_match('/^[\d.\s]+$/D',$name))$result[mb_strtolower($name)]=$name;
        }
        return array_values($result);
    }
}
