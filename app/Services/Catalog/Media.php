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
            $field.'_file'=>['nullable','image','mimes:jpg,jpeg,png,webp','max:5120','dimensions:max_width=6000,max_height=6000'],
        ];
    }
    public static function save(Request $request,string $field,?string $descriptiveName=null): ?string
    {
        if (!$request->hasFile($field.'_file')) return $request->input($field) ?: null;
        $file=$request->file($field.'_file');
        if($descriptiveName!==null){
            $stem=Str::limit(Str::slug($descriptiveName) ?: 'donghua-poster',100,'');
            $ext=match($file->getMimeType()){'image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp',default=>null};
            if(!$ext)throw ValidationException::withMessages([$field=>'Unsupported image format.']);
            $path=Storage::disk('public')->putFileAs('catalog',$file,$stem.'-'.Str::lower(Str::random(16)).'.'.$ext);
        }else $path=Storage::disk('public')->putFile('catalog',$file);
        if (!$path) throw ValidationException::withMessages([$field=>'Image upload failed. Try again.']);
        return '/storage/'.$path;
    }
    public static function publicUrl(?string $path): ?string
    {
        return $path && str_starts_with($path,'/storage/') ? PublicUrls::absolute($path) : $path;
    }
}
