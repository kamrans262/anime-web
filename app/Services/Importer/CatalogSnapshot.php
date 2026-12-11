<?php
namespace App\Services\Importer;

use App\Services\Catalog\VideoProvider;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class CatalogSnapshot
{
    public const PROVIDERS = [
        'donghuaworld'=>'DonghuaWorld','chineseanimetv'=>'ChineseAnimeTV',
        'donghua4k'=>'Donghua4K','animexin'=>'AnimeXin','licensed'=>'Licensed distributor',
    ];

    private static function imageRule(): \Closure
    {
        return static function($attribute,$value,$fail){
            $p=parse_url($value);
            if(!filter_var($value,FILTER_VALIDATE_URL)||($p['scheme']??null)!=='https'||
                isset($p['user'])||isset($p['pass'])||isset($p['port'])||!isset($p['host'])||
                !str_contains($p['host'],'.')||filter_var($p['host'],FILTER_VALIDATE_IP))
                $fail('Use a public HTTPS image URL without credentials.');
        };
    }

    /** Validated input only. Never fetch, execute or store remote HTML. */
    public function parse(string $json,bool $website=false): array
    {
        if (strlen($json)>2000000) throw ValidationException::withMessages(['snapshot'=>'Snapshot exceeds 2 MB.']);
        try { $raw=json_decode($json,true,64,JSON_THROW_ON_ERROR); }
        catch (\JsonException) { throw ValidationException::withMessages(['snapshot'=>'Invalid JSON snapshot.']); }
        if (!is_array($raw)) throw ValidationException::withMessages(['snapshot'=>'Expected a JSON object.']);
        $total=0;
        if(is_array($raw['animes']??null)) foreach($raw['animes'] as $a) {
            if(!is_array($a) || !is_array($a['seasons']??null)) continue;
            foreach($a['seasons'] as $s) {
                if(!is_array($s) || !is_array($s['episodes']??null)) continue;
                $total+=count($s['episodes']);
                if($total>3000) throw ValidationException::withMessages(['snapshot'=>'Maximum 3,000 episodes per snapshot.']);
            }
        }
        $data=Validator::make($raw,[
            'animes'=>['required','array','list','min:1','max:50'],
            'animes.*'=>['required','array:key,title,original_title,aliases,year,type,status,seasons,description,poster_url,studio,genres'],
            'animes.*.key'=>['required','string','max:190','regex:/^[a-zA-Z0-9._:-]+$/','distinct:strict'],
            'animes.*.title'=>['required','string','max:200'],
            'animes.*.original_title'=>['nullable','string','max:255'],
            'animes.*.aliases'=>['nullable','string','max:3000'],
            'animes.*.description'=>['nullable','string','max:20000'],
            'animes.*.poster_url'=>['nullable','string','max:2048',self::imageRule()],
            'animes.*.studio'=>['nullable','string','max:180'],
            'animes.*.genres'=>['sometimes','array','list','max:20'],
            'animes.*.genres.*'=>['required','string','max:100'],
            'animes.*.year'=>['nullable','integer','between:1900,2100'],
            'animes.*.type'=>['required',Rule::in(['series','movie'])],
            'animes.*.status'=>['required',Rule::in(['ongoing','completed','upcoming'])],
            'animes.*.seasons'=>['required','array','list','min:1','max:50'],
            'animes.*.seasons.*'=>['required','array:number,episodes,title,description,poster_url,banner_url'],
            'animes.*.seasons.*.number'=>['required','integer','between:1,999'],
            'animes.*.seasons.*.title'=>['nullable','string','max:200'],
            'animes.*.seasons.*.description'=>['nullable','string','max:20000'],
            'animes.*.seasons.*.poster_url'=>['nullable','string','max:2048',self::imageRule()],
            'animes.*.seasons.*.banner_url'=>['nullable','string','max:2048',self::imageRule()],
            'animes.*.seasons.*.episodes'=>['present','array','list','max:2000'],
            'animes.*.seasons.*.episodes.*'=>['required','array:number,kind,sources,title,release_date,description,thumbnail_url,external_path'],
            'animes.*.seasons.*.episodes.*.number'=>['required','integer','between:1,100000'],
            'animes.*.seasons.*.episodes.*.external_path'=>['nullable','string','max:255','regex:~^/(?:watch/)?[a-z0-9][a-z0-9-]*/?$~D'],
            'animes.*.seasons.*.episodes.*.title'=>['nullable','string','max:200'],
            'animes.*.seasons.*.episodes.*.description'=>['nullable','string','max:20000'],
            'animes.*.seasons.*.episodes.*.thumbnail_url'=>['nullable','string','max:2048',self::imageRule()],
            'animes.*.seasons.*.episodes.*.release_date'=>['nullable','date_format:Y-m-d'],
            'animes.*.seasons.*.episodes.*.kind'=>['required',Rule::in(['full','preview','upcoming','special','unknown'])],
            'animes.*.seasons.*.episodes.*.sources'=>['sometimes','array','list','max:'.VideoProvider::MAX_SOURCES],
            'animes.*.seasons.*.episodes.*.sources.*'=>['required','array:url,language,quality'],
            'animes.*.seasons.*.episodes.*.sources.*.url'=>['required','string','max:2048'],
            'animes.*.seasons.*.episodes.*.sources.*.language'=>['required',Rule::in(['en','id','zh','other'])],
            'animes.*.seasons.*.episodes.*.sources.*.quality'=>['required',Rule::in(['auto','480p','720p','1080p','4k'])],
        ])->validate();
        $count=0;
        foreach ($data['animes'] as &$anime) {
            if(str_starts_with($anime['key'],'web:')!==$website) throw ValidationException::withMessages(['snapshot'=>'The web: key namespace is reserved for reviewed website discovery.']);
            $seasons=[];
            foreach ($anime['seasons'] as &$season) {
                $sn=(int)$season['number'];
                if(isset($seasons[$sn])) throw ValidationException::withMessages(['snapshot'=>'Duplicate season number.']);
                $seasons[$sn]=true; $season['number']=$sn;
                $episodes=[];
                foreach ($season['episodes'] as &$episode) {
                    if(++$count>3000) throw ValidationException::withMessages(['snapshot'=>'Maximum 3,000 episodes per snapshot.']);
                    $n=(int)$episode['number']; $episode['number']=$n;
                    if(isset($episodes[$n])) throw ValidationException::withMessages(['snapshot'=>'Conflicting or duplicate episode number; resolve it before staging.']);
                    $episodes[$n]=true;
                    if(!empty($episode['external_path']) && (!$website || !preg_match('~-episode-'.preg_quote((string)$n,'~').'(?:-[a-z0-9-]+)?/?$~D',$episode['external_path'])))
                        throw ValidationException::withMessages(['snapshot'=>'External episode paths are reserved for reviewed website candidates.']);
                    $approved=[];
                    foreach($episode['sources']??[] as $source) {
                        $normalized=VideoProvider::normalize($source['url']);
                        if(!$normalized) throw ValidationException::withMessages(['snapshot'=>'Unsupported playback source; use an official supported embed.']);
                        $url=$normalized['embed_url'];
                        $approved[VideoProvider::identity($url)]??=['url'=>$url,'language'=>$source['language'],'quality'=>$source['quality']];
                    }
                    $episode['sources']=array_values($approved);
                }
                unset($episode);
            }
            unset($season);
        }
        unset($anime);
        return $data['animes'];
    }
}
