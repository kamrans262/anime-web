<?php
namespace App\Services\Importer;

use App\Models\Anime;

final class AnimeMatcher
{
    private static function normalize(string $title): string
    {
        return mb_strtolower(preg_replace('/[^\p{L}\p{N}\p{M}]+/u','',trim($title))??'');
    }

    private static function keys(array $data): array
    {
        $titles=[$data['title']??'',$data['original_title']??''];
        foreach(preg_split('/[,;\r\n|]+/u',$data['aliases']??'')?:[] as $alias) $titles[]=$alias;
        foreach($titles as $title) {
            // A parenthetical or bracketed alternate name is a suggestion only.
            if(preg_match('/^(.+?)\s*[\(\[]([^)\]]+)[)\]]$/u',$title,$m) &&
                !preg_match('/\b(?:season|part|movie|special|remake|final)\b|\d{4}/i',$m[2])) {
                $titles[]=$m[1]; $titles[]=$m[2];
            }
            if(preg_match('/^\[([^\]]+)\]\s*(.+)$/u',$title,$m) && !preg_match('/\b(?:season|part|movie|special|remake|final)\b|\d{4}/i',$m[1])) {
                $titles[]=$m[1]; $titles[]=$m[2];
            }
        }
        return array_values(array_unique(array_filter(array_map(self::normalize(...),$titles),fn($s)=>mb_strlen($s)>=2)));
    }

    public function suggestions(array $payload,?iterable $catalog=null): array
    {
        $keys=self::keys($payload);
        $matches=[];
        foreach(($catalog??Anime::query()->select('id','title','original_title','aliases','type','release_year')->cursor()) as $anime) {
            if($anime->type!==($payload['type']??'series')) continue;
            if(!array_intersect($keys,self::keys($anime->getAttributes()))) continue;
            $matches[]=['id'=>$anime->id,'title'=>$anime->title,'year'=>$anime->release_year,
                'year_conflict'=>!empty($payload['year']) && $anime->release_year && (int)$payload['year']!==(int)$anime->release_year];
            if(count($matches)>=20) break;
        }
        return $matches;
    }
}
