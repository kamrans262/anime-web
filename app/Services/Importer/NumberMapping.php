<?php
namespace App\Services\Importer;

use App\Models\{ImportCatalog,ImportBatch};
use Illuminate\Validation\ValidationException;

final class NumberMapping
{
    public static function resolve(ImportCatalog $catalog,array $input=[]): array
    {
        $saved=array_map(static fn($m)=>['season'=>(int)$m['season'],'offset'=>(int)$m['offset']],$catalog->number_mapping??[]);
        $mapping=$saved;
        // Older jobs used identity numbering; lock that convention for already mapped seasons.
        $legacy=$catalog->anime_id && !$saved && ImportBatch::where('catalog_id',$catalog->id)->exists();
        $known=[];
        foreach($catalog->payload['seasons'] as $season) {
            $n=$season['number']; $known[$n]=true;
            $previous=$saved[$n]??['season'=>$n,'offset'=>0];
            $proposed=$input[$n]??$previous;
            if(!is_array($proposed) || filter_var($proposed['season']??null,FILTER_VALIDATE_INT)===false ||
                filter_var($proposed['offset']??null,FILTER_VALIDATE_INT)===false)
                self::fail('Use integer destination seasons and episode offsets.');
            $target=(int)$proposed['season']; $offset=(int)$proposed['offset'];
            if($target<1 || $target>999 || $offset< -99999 || $offset>99999)
                self::fail('Destination season or episode offset is out of range.');
            $next=['season'=>$target,'offset'=>$offset];
            if((isset($saved[$n])||$legacy) && $next!==$previous)
                self::fail('Previously confirmed numbering cannot be changed. Existing permanent episode URLs are protected.');
            $mapping[$n]=$next;
        }
        foreach($input as $n=>$unused) if(!isset($known[$n]) && (!isset($saved[$n]) || !is_array($unused) ||
            (string)($unused['season']??'')!==(string)$saved[$n]['season'] || (string)($unused['offset']??'')!==(string)$saved[$n]['offset'])) self::fail('Unknown source season.');
        $seen=[];
        foreach($catalog->payload['seasons'] as $season) foreach($season['episodes'] as $ep) {
            if($ep['kind']!=='full') continue;
            $dest=self::destination($mapping,$season['number'],$ep['number']);
            if($dest['number']<1 || $dest['number']>100000) self::fail('A mapped episode number is outside 1–100000.');
            $key=$dest['season'].':'.$dest['number'];
            if(isset($seen[$key])) self::fail('Two full episodes map to the same destination. Review the offsets.');
            $seen[$key]=true;
        }
        return $mapping;
    }

    public static function destination(array $mapping,int $season,int $episode): array
    {
        $m=$mapping[$season]??['season'=>$season,'offset'=>0];
        return ['season'=>$m['season'],'number'=>$episode+$m['offset']];
    }

    private static function fail(string $message): never
    {
        throw ValidationException::withMessages(['mapping'=>$message]);
    }
}
