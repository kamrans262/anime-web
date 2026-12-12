<?php
namespace App\Services\Catalog;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class Media
{
    public static function rules(string $field): array
    {
        return [
            $field=>['nullable','string','max:2048',function($attribute,$value,$fail) {
                if (preg_match('~^/storage/catalog/[a-zA-Z0-9-]+\.(?:jpg|jpeg|png|webp)$~D',$value)) {
                    if(!Storage::disk('public')->exists(substr($value,9)))$fail('Uploaded image not found.');
                    return;
                }
                $url=parse_url($value);
                if (!filter_var($value,FILTER_VALIDATE_URL) || ($url['scheme']??'')!=='https' || isset($url['user']) || isset($url['pass'])) $fail('Enter a public HTTPS image URL.');
            }],
            $field.'_file'=>['bail','nullable','file','max:5120',function($attribute,$value,$fail){
                if(!$value instanceof \Illuminate\Http\UploadedFile || !$value->isValid()){
                    $fail('Image upload failed. Select the file again.');return;
                }
                $info=self::imageInfo($value->getRealPath());
                if(!$info){$fail('Upload a valid JPG, PNG or WebP image, up to 6000 × 6000 pixels.');return;}
            }],
        ];
    }
    /** Inspect actual bytes, not the browser MIME type or filename. Native PHP handles WebP without GD decoding. */
    private static function imageInfo(string|false $path): ?array
    {
        if(!$path||!is_file($path))return null;
        $bytes=@file_get_contents($path,false,null,0,5242881);
        return is_string($bytes)?self::inspectBytes($bytes):null;
    }

    public static function inspectBytes(string $bytes): ?array
    {
        if(strlen($bytes)>5242880)return null;
        $info=@getimagesizefromstring($bytes);
        if(!$info||$info[0]<1||$info[1]<1||$info[0]>6000||$info[1]>6000)return null;
        $ext=match($info[2]){IMAGETYPE_JPEG=>'jpg',IMAGETYPE_PNG=>'png',IMAGETYPE_WEBP=>'webp',default=>null};
        if(!$ext)return null;
        $head=substr($bytes,0,12);
        if(!is_string($head))return null;
        $valid=match($ext){
            'jpg'=>str_starts_with($head,"\xFF\xD8\xFF"),
            'png'=>str_starts_with($head,"\x89PNG\r\n\x1A\n"),
            'webp'=>strlen($head)===12&&substr($head,0,4)==='RIFF'&&substr($head,8,4)==='WEBP',
        };
        return $valid?['extension'=>$ext,'width'=>$info[0],'height'=>$info[1]]:null;
    }

    public static function save(Request $request,string $field,?string $descriptiveName=null): ?string
    {
        if (!$request->hasFile($field.'_file')) return $request->input($field) ?: null;
        $file=$request->file($field.'_file');
        $info=self::imageInfo($file->getRealPath());
        if(!$info)throw ValidationException::withMessages([$field.'_file'=>'Invalid image. Select a valid JPG, PNG or WebP file.']);
        if($descriptiveName!==null){
            $stem=Str::limit(Str::slug($descriptiveName) ?: 'donghua-poster',100,'');
            $ext=$info['extension'];
            $path=Storage::disk('public')->putFileAs('catalog',$file,$stem.'-'.Str::lower(Str::random(16)).'.'.$ext);
        }else $path=Storage::disk('public')->putFileAs('catalog',$file,Str::random(40).'.'.$info['extension']);
        if (!$path) throw ValidationException::withMessages([$field=>'Image upload failed. Try again.']);
        return '/storage/'.$path;
    }
    public static function savePosterBytes(string $bytes,string $name): string
    {
        $info=self::inspectBytes($bytes);
        if(!$info)throw ValidationException::withMessages(['poster_url'=>'Downloaded poster is invalid. Fetch the poster again.']);
        $stem=Str::limit(Str::slug($name) ?: 'donghua-poster',100,'');
        $path='catalog/'.$stem.'-'.Str::lower(Str::random(16)).'.'.$info['extension'];
        if(!Storage::disk('public')->put($path,$bytes))throw ValidationException::withMessages(['poster_url'=>'Image storage failed. Check server storage permissions.']);
        return '/storage/'.$path;
    }

    public static function renderUrl(?string $path): ?string
    {
        if($path&&preg_match('~^/storage/catalog/([a-zA-Z0-9-]{1,180}\.(?:jpg|jpeg|png|webp))$~D',$path,$m))
            return route('public.catalog-image.direct',['filename'=>$m[1]],false);
        return $path;
    }

    public static function publicUrl(?string $path): ?string
    {
        $path=self::renderUrl($path);
        return $path&&str_starts_with($path,'/')?PublicUrls::absolute($path):$path;
    }
}
