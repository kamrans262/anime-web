<?php
namespace App\Services\Importer;

use Illuminate\Validation\ValidationException;

final class EpisodeSelection
{
    public static function resolve(array $payload,array $data): array
    {
        $mode=$data['selection_mode']??'manual';
        if($mode==='manual') return [$data['episodes']??[],(bool)($data['all']??false)];
        if(!empty($data['all'])||!empty($data['episodes'])) throw ValidationException::withMessages(['episodes'=>'Choose either a range/latest mode or individual/all episodes, not both.']);
        $season=(int)($data['range_season']??0);
        $rows=[];
        foreach($payload['seasons'] as $s) {
            if($s['number']!==$season) continue;
            foreach($s['episodes'] as $e) if($e['kind']==='full') $rows[]=$e;
        }
        if($mode==='range') {
            $from=(int)($data['range_from']??0); $to=(int)($data['range_to']??0);
            if($from<1 || $to<$from || $to>100000) throw ValidationException::withMessages(['episodes'=>'Enter a valid inclusive episode range.']);
            $rows=array_values(array_filter($rows,fn($e)=>$e['number']>=$from && $e['number']<=$to));
        } elseif($mode==='latest') {
            // Latest by supplied, non-future release date only; never infer it from numbering.
            $rows=array_values(array_filter($rows,fn($e)=>!empty($e['release_date'])&&$e['release_date']<=now()->toDateString()));
            usort($rows,fn($a,$b)=>strcmp($b['release_date'],$a['release_date']));
            if(count($rows)>1 && $rows[0]['release_date']===$rows[1]['release_date'])
                throw ValidationException::withMessages(['episodes'=>'Multiple episodes share the newest date; select the intended episode manually.']);
            $rows=array_slice($rows,0,1);
        }
        if(!$rows) throw ValidationException::withMessages(['episodes'=>'No eligible full episodes found for this selection.']);
        return [array_map(fn($e)=>$season.':'.$e['number'],$rows),false];
    }
}
