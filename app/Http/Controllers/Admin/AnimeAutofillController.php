<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Anime;
use App\Services\Importer\{WebsiteDiscovery,WebsiteCooldown,InteractiveDiscovery};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Cache,DB};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class AnimeAutofillController extends Controller
{
    public function details(Request $r,WebsiteDiscovery $web,InteractiveDiscovery $interactive)
    {
        $d=$r->validate(['url'=>['required','string','max:220'],'expected_title'=>['nullable','string','max:200'],'explicit'=>['nullable','boolean']]);
        $provider=null;$slug=null;
        foreach(config('importer.websites',[]) as $id=>$site) {
            if(!$web->enabled($id)) continue;
            if(preg_match('~^https://'.preg_quote($site['host'],'~').preg_quote($site['series_prefix'],'~').'([a-z0-9][a-z0-9-]{0,150})/?$~D',trim($d['url']),$m)) {$provider=$id;$slug=$m[1];break;}
        }
        if(!$provider) throw ValidationException::withMessages(['url'=>'Use a full series URL from one of the four enabled websites.']);
        try {
            $data=Cache::remember('anime-autofill-v2-'.$provider.'-'.$slug,300,fn()=>$web->details($provider,$slug));
        } catch(WebsiteCooldown $e) {
            return response()->json(['message'=>'Website request slot is busy.','retry_in'=>max(5,$interactive->remaining($provider))],409);
        } catch(\RuntimeException $e) {
            return response()->json(['message'=>'Source unavailable or unsupported. Try a different permitted series URL.'],422);
        }
        $title=$data['fields']['title'];
        if(!empty($d['expected_title']) && mb_strtolower(trim($d['expected_title']))!==mb_strtolower(trim($title))) return response()->json(['message'=>'Title does not match. No fields were merged.'],422);
        $token=null;
        if($data['poster_path']) {
            $token=Str::random(48);
            Cache::put('anime-autofill-poster-'.$r->user()->id.'-'.$token,['provider'=>$provider,'path'=>$data['poster_path']],now()->addMinutes(15));
        }
        $matches=[];
        if(empty($d['expected_title']) && !$r->boolean('explicit')) foreach(DB::table('import_website_candidates')->where('provider','!=',$provider)->whereRaw('LOWER(title) = ?', [mb_strtolower($title)])->limit(20)->get()->groupBy('provider') as $id=>$rows) {
            if($rows->count()!==1||!$web->enabled($id)) continue;
            $site=config('importer.websites.'.$id);$candidate=$rows->first();
            $matches[]=['provider'=>$id,'url'=>'https://'.$site['host'].$site['series_prefix'].$candidate->slug.$site['series_suffix']];
        }
        $duplicates=Anime::whereRaw('LOWER(title) = ?', [mb_strtolower($title)])->limit(5)->get(['id','title']);
        return response()->json(['provider'=>$provider,'fields'=>$data['fields'],'poster_token'=>$token,'matches'=>$matches,'duplicates'=>$duplicates])->header('Cache-Control','private, no-store');
    }

    public function poster(Request $r,WebsiteDiscovery $web,InteractiveDiscovery $interactive)
    {
        $d=$r->validate(['token'=>['required','string','size:48','alpha_num'],'image_authorized'=>['accepted']]);
        $key='anime-autofill-poster-'.$r->user()->id.'-'.$d['token'];
        $saved=Cache::get($key);
        if(!$saved||!$web->enabled($saved['provider'])) return response()->json(['message'=>'Poster selection expired or source disabled.'],422);
        try {$bytes=$web->poster($saved['provider'],$saved['path']);}
        catch(WebsiteCooldown $e) {return response()->json(['message'=>'Waiting for source cooldown.','retry_in'=>max(5,$interactive->remaining($saved['provider']))],409);}
        catch(\RuntimeException $e) {return response()->json(['message'=>'Poster download unavailable. Upload an authorized image manually.'],422);}
        $info=@getimagesizefromstring($bytes);
        $types=[IMAGETYPE_JPEG=>'image/jpeg',IMAGETYPE_PNG=>'image/png',IMAGETYPE_WEBP=>'image/webp'];
        if(!$info||!isset($types[$info[2]])||strlen($bytes)>5242880||$info[0]<1||$info[1]<1||$info[0]>6000||$info[1]>6000) return response()->json(['message'=>'Unsupported poster format or size.'],422);
        // Temporary binary response; the existing validated upload saves only on Save Anime.
        Cache::forget($key);
        return response($bytes,200,['Content-Type'=>$types[$info[2]],'Cache-Control'=>'private, no-store','X-Content-Type-Options'=>'nosniff','Content-Disposition'=>'attachment']);
    }
}
